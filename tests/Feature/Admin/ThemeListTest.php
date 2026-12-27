<?php

declare(strict_types=1);

use App\Enums\ThemeStatus;
use App\Enums\VersionStatus;
use App\Models\EventType;
use App\Models\Invitation;
use App\Models\Theme;
use App\Models\ThemeVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();

    // Jenis acara divalidasi terhadap tabelnya, jadi harus ada isinya.
    EventType::factory()->create(['key' => 'wedding']);
});

it('menyembunyikan tema pensiun secara bawaan', function () {
    Theme::factory()->create(['name' => 'Sage Arch', 'status' => ThemeStatus::Published]);
    Theme::factory()->create(['name' => 'Tema Lama', 'status' => ThemeStatus::Retired]);

    // Undangan lama tetap jalan, tapi daftarnya akan penuh arsip bila
    // tema pensiun ikut ditampilkan.
    $this->actingAs($this->admin)
        ->get(route('admin.themes.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/Themes/Index')
            ->has('themes', 1)
            ->where('themes.0.name', 'Sage Arch'));
});

it('menampilkan tema pensiun bila diminta', function () {
    Theme::factory()->create(['status' => ThemeStatus::Published]);
    Theme::factory()->create(['name' => 'Tema Lama', 'status' => ThemeStatus::Retired]);

    $this->actingAs($this->admin)
        ->get(route('admin.themes.index', ['status' => 'retired']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('themes', 1)
            ->where('themes.0.name', 'Tema Lama'));
});

it('menghitung pemakaian dari undangan yang sungguhan, bukan kolom penghitung', function () {
    $theme = Theme::factory()->create(['status' => ThemeStatus::Published]);
    $version = ThemeVersion::factory()->for($theme)->create(['status' => VersionStatus::Published]);

    Invitation::factory()->count(3)->create(['theme_version_id' => $version->id]);

    // Penghitung yang tidak ada yang memperbaruinya menampilkan nol
    // selamanya, dan nol yang terlihat resmi menyesatkan.
    $this->actingAs($this->admin)
        ->get(route('admin.themes.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('themes.0.usage', 3));
});

it('membuat tema baru sebagai draf berisi section sampul', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.themes.store'), [
            'name' => 'Rustic Kraft',
            'category' => 'rustic',
            'tier' => 'basic',
            'event_type_keys' => ['wedding'],
        ])
        ->assertRedirect(route('admin.themes.index'));

    $theme = Theme::query()->where('name', 'Rustic Kraft')->sole();

    expect($theme->status)->toBe(ThemeStatus::Draft)
        ->and($theme->slug)->toBe('rustic-kraft');

    $version = $theme->versions()->sole();

    // Validator publish mewajibkan section cover, jadi tema baru sudah
    // memenuhi syarat itu sejak lahir.
    expect($version->status)->toBe(VersionStatus::Draft)
        ->and($version->version)->toBe(1)
        ->and(collect($version->config['sections'])->pluck('key')->all())->toBe(['cover']);
});

it('menolak jenis acara yang tidak terdaftar', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.themes.store'), [
            'name' => 'Ngawur',
            'category' => 'x',
            'tier' => 'basic',
            'event_type_keys' => ['tidak-ada'],
        ])
        ->assertSessionHasErrors('event_type_keys.0');
});

it('memberi slug unik saat nama bertabrakan', function () {
    Theme::factory()->create(['name' => 'Sage Arch', 'slug' => 'sage-arch']);

    $this->actingAs($this->admin)->post(route('admin.themes.store'), [
        'name' => 'Sage Arch',
        'category' => 'floral',
        'tier' => 'basic',
        'event_type_keys' => ['wedding'],
    ]);

    // Slug dipakai di URL katalog publik, jadi tabrakan diselesaikan di
    // sini, bukan dibiarkan jadi error unique constraint.
    expect(Theme::query()->pluck('slug')->all())->toContain('sage-arch', 'sage-arch-2');
});

it('menduplikat tema beserta konfigurasi versi terbitnya', function () {
    $theme = Theme::factory()->create(['name' => 'Sage Arch', 'status' => ThemeStatus::Published]);
    ThemeVersion::factory()->for($theme)->create([
        'version' => 1,
        'status' => VersionStatus::Published,
        'config' => ['schema_version' => 1, 'sections' => [['key' => 'cover', 'variant' => 'cover-arch']]],
    ]);

    $this->actingAs($this->admin)
        ->post(route('admin.themes.duplicate', $theme->slug), ['name' => 'Sage Arch Gelap'])
        ->assertRedirect(route('admin.themes.index'));

    $copy = Theme::query()->where('name', 'Sage Arch Gelap')->sole();

    // Salinan lahir sebagai draf: tema yang langsung terbit akan muncul di
    // katalog sebelum sempat diperiksa.
    expect($copy->status)->toBe(ThemeStatus::Draft)
        ->and($copy->demo_slug)->toBeNull()
        ->and($copy->versions()->sole()->config['sections'])->toHaveCount(1);
});

it('mempensiunkan tema tanpa mengganggu undangan yang memakainya', function () {
    $theme = Theme::factory()->create(['status' => ThemeStatus::Published]);
    $version = ThemeVersion::factory()->for($theme)->create(['status' => VersionStatus::Published]);
    $invitation = Invitation::factory()->create(['theme_version_id' => $version->id]);

    $this->actingAs($this->admin)->post(route('admin.themes.retire', $theme->slug));

    // Undangan menyematkan theme_version_id, jadi halaman tamu tidak
    // berubah sedikit pun.
    expect($theme->refresh()->status)->toBe(ThemeStatus::Retired)
        ->and($invitation->refresh()->theme_version_id)->toBe($version->id);
});

it('mengembalikan tema pensiun sebagai draf, bukan langsung terbit', function () {
    $theme = Theme::factory()->create(['status' => ThemeStatus::Retired]);

    $this->actingAs($this->admin)->post(route('admin.themes.restore', $theme->slug));

    // Tema dipensiunkan karena suatu alasan; mengembalikannya ke katalog
    // tanpa diperiksa dulu akan mengulang alasan itu.
    expect($theme->refresh()->status)->toBe(ThemeStatus::Draft);
});

it('menolak tamu membuka daftar tema', function () {
    $this->get(route('admin.themes.index'))->assertRedirect(route('login'));
});
