<?php

declare(strict_types=1);

use App\Enums\VersionStatus;
use App\Models\Theme;
use App\Models\ThemeVersion;
use App\Models\User;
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
            'tokens' => [
                'color' => [
                    'primary' => '#8A9A5B', 'accent' => '#C9A227', 'bg' => '#FAF7F2',
                    'surface' => '#FFFFFF', 'text' => '#2E2A26', 'muted' => '#7A736B',
                    'on_primary' => '#FFFFFF', 'overlay' => '#1A1613', 'secondary' => '#BCC9AC',
                ],
                'font' => [
                    'display' => ['family' => 'Cormorant Garamond', 'weights' => [400, 600]],
                    'body' => ['family' => 'Inter', 'weights' => [400, 500]],
                    'script' => ['family' => 'Great Vibes', 'weights' => [400]],
                ],
                'scale' => ['display' => 1.0, 'body' => 1.0],
                'radius' => 'lg',
                'frame' => 'arch',
                'ornament_set' => 'floral-sage',
                'animation' => 'fade-up',
            ],
            'sections' => [
                ['key' => 'cover', 'variant' => 'cover-arch', 'order' => 1, 'enabled' => true, 'options' => []],
            ],
            'assets' => [],
        ],
    ]);
});

function simpanToken(array $tokens): TestResponse
{
    return test()->actingAs(test()->admin)->put(
        route('admin.themes.builder.update', ['sage-arch', 1]),
        [
            'sections' => [['key' => 'cover', 'variant' => 'cover-arch', 'enabled' => true]],
            'tokens' => $tokens,
        ],
    );
}

function tokenTersimpan(): array
{
    return test()->draft->refresh()->tokens();
}

it('mengirim token tema beserta bentuk panelnya', function (): void {
    $this->actingAs($this->admin)
        ->get(route('admin.themes.builder', ['sage-arch', 1]))
        ->assertInertia(function (AssertableInertia $page): void {
            $props = $page->toArray()['props'];

            expect($props['tokens']['color']['primary'])->toBe('#8A9A5B')
                ->and(array_column($props['tokenSchema']['colors'], 'key'))->toBe([
                    'primary', 'accent', 'bg', 'surface', 'text',
                    'muted', 'on_primary', 'overlay', 'on_cover',
                ])
                ->and($props['tokenSchema']['unusedColors'])->toBe(['Sekunder']);
        });
});

it('hanya menawarkan font yang ikut dibundel halaman undangan', function (): void {
    $this->actingAs($this->admin)
        ->get(route('admin.themes.builder', ['sage-arch', 1]))
        ->assertInertia(function (AssertableInertia $page): void {
            $roles = collect($page->toArray()['props']['tokenSchema']['fontRoles'])->keyBy('key');

            expect(array_column($roles['display']['choices'], 'value'))
                ->toBe(['Cormorant Garamond', 'Playfair Display', 'Inter'])
                ->and(array_column($roles['script']['choices'], 'value'))
                ->toBe(['', 'Great Vibes'])
                ->and($roles['script']['optional'])->toBeTrue();
        });
});

it('menyimpan warna hex yang sah', function (): void {
    simpanToken(['color' => ['primary' => '#123abc', 'on_cover' => '#000000']])->assertRedirect();

    expect(tokenTersimpan()['color']['primary'])->toBe('#123ABC')
        ->and(tokenTersimpan()['color']['on_cover'])->toBe('#000000');
});

it('mempertahankan warna lama ketika kiriman tidak sah', function (): void {
    simpanToken(['color' => ['primary' => 'hijau', 'accent' => '#ABC']]);

    expect(tokenTersimpan()['color']['primary'])->toBe('#8A9A5B')
        ->and(tokenTersimpan()['color']['accent'])->toBe('#C9A227');
});

it('menyimpan warna yang belum dipakai engine apa adanya', function (): void {
    simpanToken(['color' => ['primary' => '#123ABC']]);

    expect(tokenTersimpan()['color']['secondary'])->toBe('#BCC9AC');
});

it('mengambil berat font dari daftar platform, bukan dari kiriman', function (): void {
    simpanToken(['font' => ['display' => ['family' => 'Playfair Display', 'weights' => [100, 900]]]]);

    expect(tokenTersimpan()['font']['display'])
        ->toEqual(['family' => 'Playfair Display', 'weights' => [400, 600]]);
});

it('menolak font di luar daftar platform', function (): void {
    simpanToken(['font' => ['body' => ['family' => 'Comic Sans MS']]]);

    expect(tokenTersimpan()['font']['body']['family'])->toBe('Inter');
});

it('menolak font yang tidak cocok dengan perannya', function (): void {
    simpanToken(['font' => ['body' => ['family' => 'Great Vibes']]]);

    expect(tokenTersimpan()['font']['body']['family'])->toBe('Inter');
});

it('mengizinkan font tulisan tangan dikosongkan tapi tidak font teks', function (): void {
    simpanToken(['font' => ['script' => '', 'body' => '']]);

    expect(tokenTersimpan()['font']['script'])->toBeNull()
        ->and(tokenTersimpan()['font']['body']['family'])->toBe('Inter');
});

it('menyimpan pilihan bentuk dan gerak', function (): void {
    simpanToken([
        'radius' => 'none',
        'frame' => 'gold-border',
        'ornament_set' => 'art-deco',
        'animation' => 'none',
    ]);

    expect(tokenTersimpan())
        ->toMatchArray([
            'radius' => 'none',
            'frame' => 'gold-border',
            'ornament_set' => 'art-deco',
            'animation' => 'none',
        ]);
});

it('mempertahankan pilihan lama ketika nilainya tidak dikenal', function (): void {
    simpanToken(['frame' => 'neon', 'animation' => 'salto']);

    expect(tokenTersimpan()['frame'])->toBe('arch')
        ->and(tokenTersimpan()['animation'])->toBe('fade-up');
});

it('menjepit skala tipografi ke jangkauan yang aman', function (): void {
    simpanToken(['scale' => ['display' => 4, 'body' => 0.1]]);

    // toEqual: jsonb tidak menyimpan urutan kunci.
    expect(tokenTersimpan()['scale'])->toEqual(['display' => 1.25, 'body' => 0.85]);
});

it('membiarkan token apa adanya ketika kiriman tidak menyebut token', function (): void {
    $this->actingAs($this->admin)->put(route('admin.themes.builder.update', ['sage-arch', 1]), [
        'sections' => [['key' => 'cover', 'variant' => 'cover-split', 'enabled' => true]],
    ]);

    expect(tokenTersimpan()['color']['primary'])->toBe('#8A9A5B')
        ->and(tokenTersimpan()['frame'])->toBe('arch');
});

it('menolak perubahan token pada versi yang sudah terbit', function (): void {
    $this->draft->forceFill(['status' => VersionStatus::Published])->save();

    simpanToken(['color' => ['primary' => '#000000']])->assertSessionHasErrors('sections');

    expect(tokenTersimpan()['color']['primary'])->toBe('#8A9A5B');
});
