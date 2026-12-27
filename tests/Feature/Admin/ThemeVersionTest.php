<?php

declare(strict_types=1);

use App\Enums\InvitationStatus;
use App\Enums\VersionStatus;
use App\Models\Invitation;
use App\Models\SectionVariant;
use App\Models\Theme;
use App\Models\ThemeVersion;
use App\Models\User;
use App\Services\Invitation\SectionRegistry;
use App\Services\Theme\VersionDiff;
use Database\Seeders\SectionVariantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function konfigVersi(array $sections, array $tokens = []): array
{
    return [
        'schema_version' => 1,
        'tokens' => array_replace([
            'color' => ['primary' => '#5F6C3C', 'bg' => '#FAF7F2', 'text' => '#2E2A26'],
            'font' => ['display' => ['family' => 'Cormorant Garamond'], 'body' => ['family' => 'Inter']],
            'radius' => 'lg', 'frame' => 'none', 'ornament_set' => 'none', 'animation' => 'fade',
        ], $tokens),
        'sections' => $sections,
        'assets' => [],
    ];
}

function beda(array $lama, array $baru): array
{
    return app(VersionDiff::class)->between($lama, $baru);
}

/** @return array<int, string> */
function detailSection(array $diff): array
{
    return array_map(
        fn (array $b): string => $b['change'].':'.$b['key'],
        $diff['sections'],
    );
}

beforeEach(function (): void {
    $this->seed(SectionVariantSeeder::class);

    $this->admin = User::factory()->admin()->create();
    $this->theme = Theme::factory()->create(['slug' => 'sage-arch']);

    $this->v1 = ThemeVersion::factory()->for($this->theme)->create([
        'version' => 1,
        'status' => VersionStatus::Archived,
        'config' => konfigVersi([
            ['key' => 'cover', 'variant' => 'cover-arch', 'order' => 1, 'enabled' => true, 'options' => ['overlay_opacity' => 0.35]],
            ['key' => 'story', 'variant' => 'story-timeline', 'order' => 2, 'enabled' => true, 'options' => []],
        ]),
    ]);

    $this->v2 = ThemeVersion::factory()->for($this->theme)->create([
        'version' => 2,
        'status' => VersionStatus::Published,
        'changelog' => 'Sampul diganti, kisah dihapus.',
        'config' => konfigVersi([
            ['key' => 'cover', 'variant' => 'cover-split', 'order' => 1, 'enabled' => true, 'options' => ['overlay_opacity' => 0.5]],
            ['key' => 'gift', 'variant' => 'gift-modal', 'order' => 2, 'enabled' => true, 'options' => []],
        ], ['radius' => 'sm']),
    ]);
});

// ------------------------------------------------------------------ diff

it('melihat section yang ditambah dan dihapus', function (): void {
    $d = detailSection(beda($this->v1->config, $this->v2->config));

    expect($d)->toContain('added:gift')->toContain('removed:story');
});

it('melihat varian yang berganti', function (): void {
    $cover = collect(beda($this->v1->config, $this->v2->config)['sections'])
        ->firstWhere('change', 'variant');

    expect($cover['key'])->toBe('cover')
        ->and($cover['detail'])->toContain('Cover Arch')
        ->and($cover['detail'])->toContain('Cover Split');
});

it('melihat opsi yang berubah dengan nama manusiawinya', function (): void {
    $opsi = collect(beda($this->v1->config, $this->v2->config)['sections'])
        ->firstWhere('change', 'options');

    expect($opsi['detail'])->toContain('0.35')
        ->and($opsi['detail'])->toContain('0.5')
        ->and($opsi['detail'])->not->toContain('overlay_opacity');
});

it('melihat section yang dimatikan', function (): void {
    $baru = konfigVersi([
        ['key' => 'cover', 'variant' => 'cover-arch', 'order' => 1, 'enabled' => false, 'options' => ['overlay_opacity' => 0.35]],
        ['key' => 'story', 'variant' => 'story-timeline', 'order' => 2, 'enabled' => true, 'options' => []],
    ]);

    $mati = collect(beda($this->v1->config, $baru)['sections'])->firstWhere('change', 'enabled');

    expect($mati['key'])->toBe('cover')->and($mati['detail'])->toBe('Dimatikan.');
});

it('melihat urutan yang bertukar', function (): void {
    $baru = konfigVersi([
        ['key' => 'story', 'variant' => 'story-timeline', 'order' => 1, 'enabled' => true, 'options' => []],
        ['key' => 'cover', 'variant' => 'cover-arch', 'order' => 2, 'enabled' => true, 'options' => ['overlay_opacity' => 0.35]],
    ]);

    expect(detailSection(beda($this->v1->config, $baru)))
        ->toContain('moved:cover')->toContain('moved:story');
});

it('melihat token yang berubah', function (): void {
    $token = collect(beda($this->v1->config, $this->v2->config)['tokens'])
        ->firstWhere('label', 'Sudut membulat');

    expect($token['from'])->toBe('Membulat (16px)')->and($token['to'])->toBe('Sedikit tumpul (6px)');
});

it('tidak melaporkan apa-apa untuk dua config yang sama', function (): void {
    $d = beda($this->v1->config, $this->v1->config);

    expect($d['sections'])->toBe([])->and($d['tokens'])->toBe([]);
});

it('tetap menyebut nama varian yang sudah dinonaktifkan', function (): void {
    // Registry menyimpan varian nonaktif juga, jadi namanya masih terbaca.
    SectionVariant::query()
        ->where('variant_key', 'cover-arch')->update(['is_active' => false]);
    app(SectionRegistry::class)->flush();

    $cover = collect(beda($this->v1->config, $this->v2->config)['sections'])
        ->firstWhere('change', 'variant');

    expect($cover['detail'])->toContain('Cover Arch');
});

it('jatuh ke kunci mentah ketika varian sudah tidak ada sama sekali', function (): void {
    SectionVariant::query()->where('variant_key', 'cover-arch')->delete();
    app(SectionRegistry::class)->flush();

    $cover = collect(beda($this->v1->config, $this->v2->config)['sections'])
        ->firstWhere('change', 'variant');

    expect($cover['detail'])->toContain('cover-arch');
});

// ----------------------------------------------------------------- halaman

it('menampilkan riwayat, banding, dan undangan tertinggal', function (): void {
    Invitation::factory()->create([
        'theme_version_id' => $this->v1->id,
        'slug' => 'ayu-rizky',
        'status' => InvitationStatus::Published,
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.themes.versions', 'sage-arch'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Themes/Versions')
            ->where('target', 2)
            ->has('versions', 2)
            ->has('diff.sections')
            ->where('tertinggal.0.slug', 'ayu-rizky')
            ->where('tertinggal.0.version', 1)
            ->where('tertinggal.0.live', true)
            ->where('tertinggal.0.beku', false));
});

it('menandai undangan yang susunan sectionnya ditimpa', function (): void {
    Invitation::factory()->create([
        'theme_version_id' => $this->v1->id,
        'slug' => 'beku',
        'theme_overrides' => ['sections' => [['key' => 'cover', 'variant' => 'cover-arch']]],
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.themes.versions', 'sage-arch'))
        ->assertInertia(fn ($page) => $page->where('tertinggal.0.beku', true));
});

it('tidak menghitung undangan tema lain sebagai tertinggal', function (): void {
    $lain = ThemeVersion::factory()->for(Theme::factory()->create())->create([
        'version' => 1,
        'status' => VersionStatus::Published,
        'config' => konfigVersi([]),
    ]);
    Invitation::factory()->create(['theme_version_id' => $lain->id]);

    $this->actingAs($this->admin)
        ->get(route('admin.themes.versions', 'sage-arch'))
        ->assertInertia(fn ($page) => $page->has('tertinggal', 0));
});

it('membandingkan dua versi yang diminta', function (): void {
    $this->actingAs($this->admin)
        ->get(route('admin.themes.versions', ['sage-arch', 'dari' => 2, 'ke' => 1]))
        ->assertInertia(fn ($page) => $page->where('dari', 2)->where('ke', 1));
});

// ------------------------------------------------------------------ pindah

it('memindahkan undangan ke versi terbit', function (): void {
    $undangan = Invitation::factory()->create([
        'theme_version_id' => $this->v1->id,
        'slug' => 'ayu-rizky',
    ]);

    $this->actingAs($this->admin)
        ->post(route('admin.themes.versions.move', 'sage-arch'), ['slugs' => ['ayu-rizky']])
        ->assertRedirect();

    expect($undangan->refresh()->theme_version_id)->toBe($this->v2->id);
});

it('memindahkan beberapa undangan sekaligus', function (): void {
    foreach (['satu', 'dua', 'tiga'] as $slug) {
        Invitation::factory()->create(['theme_version_id' => $this->v1->id, 'slug' => $slug]);
    }

    $this->actingAs($this->admin)
        ->post(route('admin.themes.versions.move', 'sage-arch'), [
            'slugs' => ['satu', 'dua', 'tiga'],
        ]);

    expect(Invitation::where('theme_version_id', $this->v2->id)->count())->toBe(3);
});

it('menolak memindahkan undangan tema lain', function (): void {
    $lain = ThemeVersion::factory()->for(Theme::factory()->create())->create([
        'version' => 1,
        'status' => VersionStatus::Published,
        'config' => konfigVersi([]),
    ]);
    $asing = Invitation::factory()->create(['theme_version_id' => $lain->id, 'slug' => 'asing']);

    $this->actingAs($this->admin)
        ->post(route('admin.themes.versions.move', 'sage-arch'), ['slugs' => ['asing']]);

    expect($asing->refresh()->theme_version_id)->toBe($lain->id);
});

it('menolak memindahkan ketika versi terbit tidak lolos pemeriksaan', function (): void {
    $config = $this->v2->config;
    // Putih di atas sage lama hanya 3,06:1.
    $config['tokens']['color']['primary'] = '#8A9A5B';
    $config['tokens']['color']['on_primary'] = '#FFFFFF';
    $this->v2->forceFill(['config' => $config])->save();

    $undangan = Invitation::factory()->create([
        'theme_version_id' => $this->v1->id,
        'slug' => 'ayu-rizky',
    ]);

    $this->actingAs($this->admin)
        ->post(route('admin.themes.versions.move', 'sage-arch'), ['slugs' => ['ayu-rizky']])
        ->assertSessionHasErrors('slugs');

    expect($undangan->refresh()->theme_version_id)->toBe($this->v1->id);
});

it('menolak memindahkan ketika tema belum punya versi terbit', function (): void {
    $this->v2->forceFill(['status' => VersionStatus::Draft])->save();

    $this->actingAs($this->admin)
        ->post(route('admin.themes.versions.move', 'sage-arch'), ['slugs' => ['apa-saja']])
        ->assertSessionHasErrors('slugs');
});

it('mewajibkan setidaknya satu undangan dipilih', function (): void {
    $this->actingAs($this->admin)
        ->post(route('admin.themes.versions.move', 'sage-arch'), ['slugs' => []])
        ->assertSessionHasErrors('slugs');
});

it('menolak admin yang tidak masuk', function (): void {
    $this->get(route('admin.themes.versions', 'sage-arch'))->assertRedirect(route('login'));
});
