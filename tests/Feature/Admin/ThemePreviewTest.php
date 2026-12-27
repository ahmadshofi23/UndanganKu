<?php

declare(strict_types=1);

use App\Enums\VersionStatus;
use App\Models\Invitation;
use App\Models\Theme;
use App\Models\ThemeVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo('2026-12-28 09:00:00');
    $this->seed();

    $this->admin = User::factory()->admin()->create();
    $this->theme = Theme::query()->where('slug', 'sage-arch')->sole();
    $this->draft = ThemeVersion::factory()->for($this->theme)->create([
        'version' => 2,
        'status' => VersionStatus::Draft,
        'config' => $this->theme->publishedVersion->config,
    ]);
});

function pratinjau(array $payload = []): TestResponse
{
    return test()->actingAs(test()->admin)
        ->post(route('admin.themes.preview', ['sage-arch', 2]), $payload);
}

it('merender draf di atas data undangan contoh', function (): void {
    $response = pratinjau();

    $response->assertOk();

    // Nama dari sample_data jenis acara, lewat undangan demo.
    expect($response->getContent())->toContain('uk-shell');
});

it('menandai halaman sebagai pratinjau', function (): void {
    $html = pratinjau()->getContent();

    expect($html)->toContain('data-preview="1"')
        ->and($html)->toContain('uk-preview-banner');
});

it('merender susunan yang dikirim, bukan yang tersimpan', function (): void {
    $html = pratinjau([
        'sections' => [
            ['key' => 'cover', 'variant' => 'cover-arch', 'enabled' => true, 'options' => []],
            ['key' => 'closing', 'variant' => 'closing-simple', 'enabled' => true, 'options' => []],
        ],
    ])->getContent();

    $badan = substr($html, (int) strpos($html, '<body'));

    expect($badan)->toContain('uk-cover')
        ->and($badan)->not->toContain('uk-gallery')
        ->and($badan)->not->toContain('uk-rsvp');
});

it('memakai token yang dikirim', function (): void {
    $html = pratinjau([
        'tokens' => ['color' => ['primary' => '#B03A2E'], 'frame' => 'gold-border'],
    ])->getContent();

    expect($html)->toContain('--uk-color-primary:#B03A2E')
        ->and($html)->toContain('uk-frame-gold-border');
});

it('melewati section yang dimatikan', function (): void {
    $html = pratinjau([
        'sections' => [
            ['key' => 'cover', 'variant' => 'cover-arch', 'enabled' => true, 'options' => []],
            ['key' => 'gallery', 'variant' => 'gallery-grid', 'enabled' => false, 'options' => []],
        ],
    ])->getContent();

    expect(substr($html, (int) strpos($html, '<body')))->not->toContain('uk-gallery');
});

it('mengabaikan varian yang tidak dikenal alih-alih gagal', function (): void {
    pratinjau([
        'sections' => [
            ['key' => 'cover', 'variant' => 'cover-arch', 'enabled' => true, 'options' => []],
            ['key' => 'gallery', 'variant' => 'gallery-hologram', 'enabled' => true, 'options' => []],
        ],
    ])->assertOk();
});

it('menyaring opsi lewat jalur yang sama dengan penyimpanan', function (): void {
    $html = pratinjau([
        'sections' => [
            [
                'key' => 'gallery',
                'variant' => 'gallery-grid',
                'enabled' => true,
                'options' => ['columns' => 3, 'warna_favorit' => 'merah'],
            ],
        ],
    ])->getContent();

    expect($html)->toContain('uk-cols--3');
});

it('bisa dibuka untuk versi yang sudah terbit', function (): void {
    test()->actingAs($this->admin)
        ->post(route('admin.themes.preview', ['sage-arch', 1]))
        ->assertOk();
});

it('memberi tahu ketika tema belum punya data contoh', function (): void {
    Invitation::query()->where('is_demo', true)->update(['is_demo' => false]);

    $response = pratinjau();

    $response->assertOk();
    expect($response->getContent())->toContain('Belum ada data contoh');
});

it('meminjam undangan demo tema lain ketika tema ini belum punya', function (): void {
    $baru = Theme::factory()->create([
        'slug' => 'tema-baru',
        'demo_slug' => null,
        'event_type_keys' => ['wedding'],
    ]);
    ThemeVersion::factory()->for($baru)->create([
        'version' => 1,
        'status' => VersionStatus::Draft,
        'config' => $this->theme->publishedVersion->config,
    ]);

    test()->actingAs($this->admin)
        ->post(route('admin.themes.preview', ['tema-baru', 1]))
        ->assertOk()
        ->assertSee('uk-shell', false);
});

it('menolak admin yang tidak masuk', function (): void {
    $this->post(route('admin.themes.preview', ['sage-arch', 2]))->assertRedirect(route('login'));
});
