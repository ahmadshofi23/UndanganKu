<?php

declare(strict_types=1);

use App\Enums\VersionStatus;
use App\Models\Theme;
use App\Models\ThemeVersion;
use App\Models\User;
use Database\Seeders\SectionVariantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(SectionVariantSeeder::class);

    $this->admin = User::factory()->admin()->create();
    $this->theme = Theme::factory()->create(['name' => 'Sage Arch', 'slug' => 'sage-arch']);
    $this->draft = ThemeVersion::factory()->for($this->theme)->create([
        'version' => 1,
        'status' => VersionStatus::Draft,
        'config' => [
            'schema_version' => 1,
            'tokens' => [],
            'sections' => [
                ['key' => 'cover', 'variant' => 'cover-arch', 'order' => 1, 'enabled' => true, 'options' => ['text_align' => 'left']],
                ['key' => 'profile', 'variant' => 'profile-dual', 'order' => 2, 'enabled' => true, 'options' => []],
                ['key' => 'music', 'variant' => 'music-mini', 'order' => 3, 'enabled' => true, 'options' => []],
            ],
            'assets' => [],
        ],
    ]);
});

function susunan(ThemeVersion $version): array
{
    return collect($version->refresh()->sections())
        ->map(fn (array $s): string => "{$s['key']}:{$s['order']}:".($s['enabled'] ? 'on' : 'off'))
        ->all();
}

it('menampilkan susunan section draf beserta katalognya', function (): void {
    $this->actingAs($this->admin)
        ->get(route('admin.themes.builder', ['sage-arch', 1]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/Themes/Builder')
            ->where('version.editable', true)
            ->has('sections', 3)
            ->where('sections.0.key', 'cover')
            ->where('sections.0.label', 'Sampul')
            ->where('catalog.0.key', 'cover')
        );
});

it('menaruh section melayang di belakang katalog', function (): void {
    $this->actingAs($this->admin)
        ->get(route('admin.themes.builder', ['sage-arch', 1]))
        ->assertInertia(function (AssertableInertia $page): void {
            $catalog = $page->toArray()['props']['catalog'];
            $floating = array_column($catalog, 'floating');

            // Tidak ada section biasa sesudah section melayang pertama.
            expect($floating)->toBe(array_values(array_merge(
                array_fill(0, count(array_filter($floating, fn ($f) => $f === false)), false),
                array_fill(0, count(array_filter($floating)), true),
            )));
        });
});

it('menyimpan urutan baru dari posisi array', function (): void {
    $this->actingAs($this->admin)
        ->put(route('admin.themes.builder.update', ['sage-arch', 1]), [
            'sections' => [
                ['key' => 'profile', 'variant' => 'profile-card', 'enabled' => true],
                ['key' => 'cover', 'variant' => 'cover-arch', 'enabled' => false],
            ],
        ])
        ->assertRedirect();

    expect(susunan($this->draft))->toBe(['profile:1:on', 'cover:2:off']);
    expect($this->draft->sections()[0]['variant'])->toBe('profile-card');
});

it('mempertahankan opsi section saat variannya diganti', function (): void {
    $this->actingAs($this->admin)
        ->put(route('admin.themes.builder.update', ['sage-arch', 1]), [
            'sections' => [
                ['key' => 'cover', 'variant' => 'cover-split', 'enabled' => true],
            ],
        ])
        ->assertRedirect();

    expect($this->draft->refresh()->sections()[0]['options'])->toBe(['text_align' => 'left']);
});

it('menolak varian yang tidak dikenal engine', function (): void {
    $this->actingAs($this->admin)
        ->put(route('admin.themes.builder.update', ['sage-arch', 1]), [
            'sections' => [
                ['key' => 'cover', 'variant' => 'cover-hologram', 'enabled' => true],
            ],
        ])
        ->assertSessionHasErrors('sections.0.variant');

    expect($this->draft->refresh()->sections())->toHaveCount(3);
});

it('menolak section yang terpasang dua kali', function (): void {
    $this->actingAs($this->admin)
        ->put(route('admin.themes.builder.update', ['sage-arch', 1]), [
            'sections' => [
                ['key' => 'cover', 'variant' => 'cover-arch', 'enabled' => true],
                ['key' => 'cover', 'variant' => 'cover-split', 'enabled' => true],
            ],
        ])
        ->assertSessionHasErrors('sections.1.key');
});

it('menolak perubahan pada versi yang sudah terbit', function (): void {
    $terbit = ThemeVersion::factory()->for($this->theme)->create([
        'version' => 2,
        'status' => VersionStatus::Published,
        'config' => $this->draft->config,
    ]);

    $this->actingAs($this->admin)
        ->put(route('admin.themes.builder.update', ['sage-arch', 2]), [
            'sections' => [['key' => 'cover', 'variant' => 'cover-split', 'enabled' => true]],
        ])
        ->assertSessionHasErrors('sections');

    expect($terbit->refresh()->sections()[0]['variant'])->toBe('cover-arch');
});

it('menandai versi terbit sebagai hanya-baca', function (): void {
    ThemeVersion::factory()->for($this->theme)->create([
        'version' => 2,
        'status' => VersionStatus::Published,
        'config' => $this->draft->config,
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.themes.builder', ['sage-arch', 2]))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('version.editable', false));
});

it('membuka draf yang sudah ada alih-alih membuat draf kedua', function (): void {
    $this->actingAs($this->admin)
        ->post(route('admin.themes.draft', 'sage-arch'))
        ->assertRedirect(route('admin.themes.builder', ['sage-arch', 1]));

    expect($this->theme->versions()->count())->toBe(1);
});

it('membuat draf baru dari versi terbit ketika belum ada draf', function (): void {
    $this->draft->forceFill(['status' => VersionStatus::Published])->save();

    $this->actingAs($this->admin)
        ->post(route('admin.themes.draft', 'sage-arch'))
        ->assertRedirect(route('admin.themes.builder', ['sage-arch', 2]));

    $baru = $this->theme->versions()->where('version', 2)->sole();

    expect($baru->status)->toBe(VersionStatus::Draft)
        ->and($baru->sections())->toHaveCount(3);
});

it('membuang section yang variannya sudah dinonaktifkan dari tampilan builder', function (): void {
    $config = $this->draft->config;
    $config['sections'][] = ['key' => 'cover', 'variant' => 'cover-pensiun', 'order' => 9, 'enabled' => true];
    $this->draft->forceFill(['config' => $config])->save();

    $this->actingAs($this->admin)
        ->get(route('admin.themes.builder', ['sage-arch', 1]))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('sections', 3));
});

it('menolak admin yang tidak masuk', function (): void {
    $this->get(route('admin.themes.builder', ['sage-arch', 1]))->assertRedirect(route('login'));
});
