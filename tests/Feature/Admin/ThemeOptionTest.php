<?php

declare(strict_types=1);

use App\Enums\VersionStatus;
use App\Models\Theme;
use App\Models\ThemeVersion;
use App\Models\User;
use App\Services\Theme\SectionCatalog;
use Database\Seeders\SectionVariantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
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
                ['key' => 'cover', 'variant' => 'cover-arch', 'order' => 1, 'enabled' => true, 'options' => []],
                ['key' => 'gallery', 'variant' => 'gallery-grid', 'order' => 2, 'enabled' => true, 'options' => []],
                ['key' => 'bottomnav', 'variant' => 'bottomnav-icon', 'order' => 3, 'enabled' => true, 'options' => []],
            ],
            'assets' => [],
        ],
    ]);
});

function simpanOpsi(array $options, string $key = 'cover', string $variant = 'cover-arch'): TestResponse
{
    return test()->actingAs(test()->admin)->put(
        route('admin.themes.builder.update', ['sage-arch', 1]),
        ['sections' => [['key' => $key, 'variant' => $variant, 'enabled' => true, 'options' => $options]]],
    );
}

function opsiTersimpan(string $key = 'cover'): array
{
    return collect(test()->draft->refresh()->sections())
        ->firstWhere('key', $key)['options'] ?? [];
}

it('mengirim bentuk tiap opsi beserta nilai bawaannya', function (): void {
    $this->actingAs($this->admin)
        ->get(route('admin.themes.builder', ['sage-arch', 1]))
        ->assertInertia(function (AssertableInertia $page): void {
            $cover = collect($page->toArray()['props']['catalog'])->firstWhere('key', 'cover');
            $opacity = collect($cover['options'])->firstWhere('key', 'overlay_opacity');
            $align = collect($cover['options'])->firstWhere('key', 'text_align');

            expect($opacity['type'])->toBe('range')
                ->and($opacity['default'])->toBe(0.35)
                ->and($align['type'])->toBe('select')
                ->and(array_column($align['choices'], 'value'))->toBe(['left', 'center', 'right']);
        });
});

it('menawarkan opsi yang sudah dibaca engine', function (): void {
    /*
     * Dulu test ini menegaskan kebalikannya: gift.show_address dan
     * wishes.per_page terdaftar "belum didukung" sehingga panel
     * menyembunyikannya. Keduanya disambungkan ke engine pada 29
     * Desember 2026, tapi tertinggal di daftar itu — jadi engine
     * membacanya sementara admin tidak punya kontrol untuk mengubahnya,
     * dan test ini mengunci keadaan setengah jalan tersebut.
     */
    $catalog = app(SectionCatalog::class);

    expect($catalog->unsupportedOptions('gift'))->toBe([])
        ->and(array_column($catalog->options('gift'), 'key'))->toContain('show_address')
        ->and($catalog->unsupportedOptions('wishes'))->toBe([])
        ->and(array_column($catalog->options('wishes'), 'key'))->toContain('per_page');
});

it('tidak lagi menawarkan opsi yang dibuang dari registry', function (): void {
    $catalog = app(SectionCatalog::class);

    expect(array_column($catalog->options('countdown'), 'key'))->not->toContain('labels')
        ->and(array_column($catalog->options('particles'), 'key'))->not->toContain('color')
        ->and($catalog->options('video'))->toBe([])
        ->and($catalog->unsupportedOptions('countdown'))->toBe([])
        ->and($catalog->unsupportedOptions('particles'))->toBe([]);
});

it('menyimpan opsi yang sah', function (): void {
    simpanOpsi(['text_align' => 'left', 'show_scroll_hint' => false, 'button_label' => 'Buka'])
        ->assertRedirect();

    /*
     * toEqual, bukan toBe: jsonb PostgreSQL tidak menyimpan urutan kunci —
     * ia mengurutkannya sendiri menurut panjang lalu abjad.
     */
    expect(opsiTersimpan())->toEqual([
        'text_align' => 'left',
        'show_scroll_hint' => false,
        'button_label' => 'Buka',
    ]);
});

it('membuang opsi yang bukan milik section itu', function (): void {
    simpanOpsi(['text_align' => 'left', 'columns' => 3, 'warna_favorit' => 'merah']);

    expect(opsiTersimpan())->toBe(['text_align' => 'left']);
});

it('membuang pilihan di luar daftar yang sah', function (): void {
    simpanOpsi(['text_align' => 'justify', 'date_format' => 'medium']);

    expect(opsiTersimpan())->toBe(['date_format' => 'medium']);
});

it('membuang nilai yang jenisnya salah', function (): void {
    simpanOpsi(['show_scroll_hint' => 'iya', 'button_label' => '   ']);

    expect(opsiTersimpan())->toBe([]);
});

it('menjepit angka ke jangkauannya alih-alih menolak simpanan', function (): void {
    simpanOpsi(['overlay_opacity' => 9.5]);

    expect(opsiTersimpan())->toBe(['overlay_opacity' => 0.8]);
});

it('menerima pilihan berangka yang datang sebagai teks', function (): void {
    simpanOpsi(['columns' => '3'], 'gallery', 'gallery-grid');

    expect(opsiTersimpan('gallery'))->toBe(['columns' => 3]);
});

it('memotong daftar tujuan navigasi ke batasnya', function (): void {
    simpanOpsi(
        ['items' => ['cover', 'profile', 'events', 'rsvp', 'gallery', 'wishes', 'gift']],
        'bottomnav',
        'bottomnav-icon',
    );

    expect(opsiTersimpan('bottomnav')['items'])->toHaveCount(5);
});

it('mempertahankan opsi tersimpan ketika kiriman tidak menyebut opsi', function (): void {
    simpanOpsi(['text_align' => 'left']);

    $this->actingAs($this->admin)->put(route('admin.themes.builder.update', ['sage-arch', 1]), [
        'sections' => [['key' => 'cover', 'variant' => 'cover-split', 'enabled' => true]],
    ]);

    expect(opsiTersimpan())->toBe(['text_align' => 'left']);
});

it('mengosongkan opsi ketika kiriman menyebut opsi kosong', function (): void {
    simpanOpsi(['text_align' => 'left']);
    simpanOpsi([]);

    expect(opsiTersimpan())->toBe([]);
});
