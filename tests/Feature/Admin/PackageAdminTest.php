<?php

declare(strict_types=1);

use App\Enums\ThemeTier;
use App\Models\Order;
use App\Models\Package;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

/** Isian form yang sah; tiap test menimpa yang sedang diujinya saja. */
function paketValid(array $override = []): array
{
    return [
        'name' => 'Premium',
        'price' => 299_000,
        'duration_days' => 365,
        'max_guests' => 500,
        'max_photos' => 15,
        'max_revisions' => 3,
        'theme_tier' => 'premium',
        'features' => ['custom_music' => true, 'video' => true],
        'is_active' => true,
        'sort_order' => 2,
        ...$override,
    ];
}

it('menampilkan paket nonaktif juga, tidak seperti tema pensiun', function () {
    Package::factory()->create(['name' => 'Basic', 'sort_order' => 1]);
    Package::factory()->create(['name' => 'Paket Lama', 'sort_order' => 2, 'is_active' => false]);

    // Paket nonaktif hanya hilang dari etalase. Kalau ia juga disembunyikan
    // di sini, tidak ada lagi cara mengaktifkannya tanpa menyentuh kode.
    $this->actingAs($this->admin)
        ->get(route('admin.packages.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/Packages/Index')
            ->has('packages', 2)
            ->where('packages.1.name', 'Paket Lama')
            ->where('packages.1.isActive', false));
});

it('menyebutkan tema tier mana yang dibuka tiap tier paket', function () {
    // "Premium" hanyalah sebuah kata sampai halaman ini menyebutkan bahwa
    // paket Premium juga memuat tema Basic.
    $this->actingAs($this->admin)
        ->get(route('admin.packages.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('tiers', 3)
            ->where('tiers.0.includes', ['Basic'])
            ->where('tiers.1.includes', ['Basic', 'Premium'])
            ->where('tiers.2.includes', ['Basic', 'Premium', 'Exclusive']));
});

it('mengirim semua kunci fitur resmi meski jsonb paketnya belum lengkap', function () {
    Package::factory()->create(['features' => ['qr_checkin' => true]]);

    // Form tidak boleh mengirim null untuk fitur yang belum pernah disetel:
    // itu akan menghapusnya dari jsonb saat disimpan.
    $this->actingAs($this->admin)
        ->get(route('admin.packages.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('featureKeys', count(Package::FEATURE_KEYS))
            ->where('packages.0.features.qr_checkin', true)
            ->where('packages.0.features.remove_watermark', false));
});

it('membuat paket baru beserta slugnya', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.packages.store'), paketValid(['name' => 'Premium Plus']))
        ->assertRedirect(route('admin.packages.index'));

    $package = Package::query()->where('name', 'Premium Plus')->sole();

    expect($package->slug)->toBe('premium-plus')
        ->and($package->theme_tier)->toBe(ThemeTier::Premium)
        ->and($package->price)->toBe(299_000);
});

it('memberi slug unik saat nama paket bertabrakan', function () {
    Package::factory()->create(['name' => 'Premium', 'slug' => 'premium']);

    $this->actingAs($this->admin)->post(route('admin.packages.store'), paketValid());

    // Slug dipakai di URL etalase, jadi tabrakan diselesaikan di sini, bukan
    // dibiarkan jadi error unique constraint.
    expect(Package::query()->pluck('slug')->all())->toContain('premium', 'premium-2');
});

it('mengubah harga tanpa menyentuh pesanan yang sudah masuk', function () {
    $package = Package::factory()->create(['price' => 299_000]);
    $order = Order::factory()->create(['package_id' => $package->id, 'amount' => 299_000]);

    $this->actingAs($this->admin)
        ->put(route('admin.packages.update', $package->slug), paketValid(['price' => 349_000]))
        ->assertRedirect(route('admin.packages.index'));

    // orders.amount menyimpan harga saat pemesanan dan tidak pernah dibaca
    // ulang lewat relasi: menaikkan harga tidak menagih ulang yang sudah bayar.
    expect($package->refresh()->price)->toBe(349_000)
        ->and($order->refresh()->amount)->toBe(299_000);
});

it('tidak mengubah slug meski nama paketnya berubah', function () {
    $package = Package::factory()->create(['name' => 'Premium', 'slug' => 'premium']);

    $this->actingAs($this->admin)->put(
        route('admin.packages.update', $package->slug),
        paketValid(['name' => 'Premium Baru']),
    );

    // Slug dipakai di /paket dan di form pesanan; menggantinya mematikan
    // setiap tautan paket yang sudah pernah dibagikan.
    expect($package->refresh()->name)->toBe('Premium Baru')
        ->and($package->slug)->toBe('premium');
});

it('mengubah tier paket sehingga tema tier itu ikut terbuka', function () {
    $package = Package::factory()->create(['theme_tier' => ThemeTier::Basic]);
    $theme = Theme::factory()->create(['tier' => ThemeTier::Premium]);

    expect($package->allowsTheme($theme))->toBeFalse();

    $this->actingAs($this->admin)->put(
        route('admin.packages.update', $package->slug),
        paketValid(['theme_tier' => 'premium']),
    );

    // Inilah gunanya halaman ini: tier yang dipilih saat membuat tema baru
    // tidak berarti apa-apa sampai ada paket yang membukanya.
    expect($package->refresh()->allowsTheme($theme))->toBeTrue();
});

it('menyimpan hanya kunci fitur yang dikenal', function () {
    $package = Package::factory()->create();

    $this->actingAs($this->admin)->put(
        route('admin.packages.update', $package->slug),
        paketValid(['features' => ['video' => true, 'fitur_karangan' => true]]),
    );

    // Kunci asing tidak pernah mengunci apa pun, tapi tetap tampil di halaman
    // harga — jadi salah ketik akan menjual fitur yang tidak ada.
    //
    // Dibandingkan sebagai himpunan, bukan urutan: jsonb Postgres menyimpan
    // kunci dalam urutannya sendiri (panjang dulu, baru abjad), jadi urutan
    // di sini bukan sesuatu yang boleh dijanjikan. Urutan tampil di layar
    // datang dari FEATURE_KEYS lewat PackageListController.
    $tersimpan = array_keys($package->refresh()->features);
    sort($tersimpan);
    $resmi = Package::FEATURE_KEYS;
    sort($resmi);

    expect($tersimpan)->toBe($resmi)
        ->and($package->hasFeature('video'))->toBeTrue()
        ->and($package->hasFeature('qr_checkin'))->toBeFalse();
});

it('menonaktifkan paket tanpa menghapusnya', function () {
    $package = Package::factory()->create(['is_active' => true]);
    Order::factory()->create(['package_id' => $package->id]);

    $this->actingAs($this->admin)->put(
        route('admin.packages.update', $package->slug),
        paketValid(['is_active' => false]),
    );

    // Hilang dari etalase, pesanan lamanya utuh: orders.package_id menunjuk
    // ke sini dan laporan pendapatan per paket membacanya.
    expect($package->refresh()->is_active)->toBeFalse()
        ->and(Package::active()->count())->toBe(0)
        ->and($package->orders()->count())->toBe(1);
});

it('menolak tier yang tidak terdaftar', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.packages.store'), paketValid(['theme_tier' => 'platinum']))
        ->assertSessionHasErrors('theme_tier');

    expect(Package::query()->count())->toBe(0);
});

it('menolak harga negatif dan masa aktif nol', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.packages.store'), paketValid(['price' => -1, 'duration_days' => 0]))
        ->assertSessionHasErrors(['price', 'duration_days']);
});

it('menerima batas tamu nol sebagai tak terbatas', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.packages.store'), paketValid(['name' => 'Exclusive', 'max_guests' => 0]));

    expect(Package::query()->where('name', 'Exclusive')->sole()->hasUnlimitedGuests())->toBeTrue();
});

it('menolak tamu membuka halaman paket admin', function () {
    $this->get(route('admin.packages.index'))->assertRedirect(route('login'));

    $package = Package::factory()->create(['price' => 299_000]);
    $this->put(route('admin.packages.update', $package->slug), paketValid(['price' => 1]))
        ->assertRedirect(route('login'));

    expect($package->refresh()->price)->toBe(299_000);
});
