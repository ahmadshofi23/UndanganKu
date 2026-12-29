<?php

declare(strict_types=1);

use App\Enums\ThemeStatus;
use App\Enums\VersionStatus;
use App\Models\SectionVariant;
use App\Models\Theme;
use App\Models\ThemeVersion;
use App\Models\User;
use App\Services\Invitation\SectionRegistry;
use App\Services\Theme\Contrast;
use App\Services\Theme\PublishValidator;
use Database\Seeders\SectionVariantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

function konfigSah(array $ganti = []): array
{
    return array_replace([
        'schema_version' => 1,
        'tokens' => [
            'color' => [
                'primary' => '#5F6C3C', 'accent' => '#C9A227', 'bg' => '#FAF7F2',
                'surface' => '#FFFFFF', 'text' => '#2E2A26', 'muted' => '#6E6760',
                'on_primary' => '#FFFFFF', 'overlay' => '#1A1613',
            ],
            'font' => [
                'display' => ['family' => 'Cormorant Garamond', 'weights' => [400, 600]],
                'body' => ['family' => 'Inter', 'weights' => [400, 500]],
                'script' => null,
            ],
            'radius' => 'lg', 'frame' => 'none', 'ornament_set' => 'none', 'animation' => 'fade',
        ],
        'sections' => [
            ['key' => 'cover', 'variant' => 'cover-arch', 'order' => 1, 'enabled' => true, 'options' => []],
            ['key' => 'closing', 'variant' => 'closing-simple', 'order' => 2, 'enabled' => true, 'options' => []],
        ],
        'assets' => [],
    ], $ganti);
}

function aturan(array $config): array
{
    return array_column(app(PublishValidator::class)->check($config), 'rule');
}

beforeEach(function (): void {
    $this->seed(SectionVariantSeeder::class);

    $this->admin = User::factory()->admin()->create();
    $this->theme = Theme::factory()->create(['slug' => 'sage-arch', 'status' => ThemeStatus::Draft]);
    $this->draft = ThemeVersion::factory()->for($this->theme)->create([
        'version' => 1,
        'status' => VersionStatus::Draft,
        'config' => konfigSah(),
        'changelog' => null,
    ]);
});

function publish(array $data = ['changelog' => 'Versi pertama.']): TestResponse
{
    return test()->actingAs(test()->admin)
        ->post(route('admin.themes.publish', ['sage-arch', 1]), $data);
}

// ------------------------------------------------------------- validator

it('meloloskan konfigurasi yang sah', function (): void {
    /*
     * Palet ini menyalin sage-arch yang sungguhan, dan sejak kontras
     * diukur ke latar halaman yang benar-benar dirender, ia membawa dua
     * peringatan yang jujur: teks redup 4,35:1 dan teks aksen 1,89:1.
     * Keduanya peringatan, bukan penghalang — yang diuji di sini adalah
     * tidak ada yang memblokir publikasi.
     */
    $temuan = app(PublishValidator::class)->check(konfigSah());

    expect(collect($temuan)->where('level', 'blocking')->pluck('rule')->all())->toBe([])
        ->and(app(PublishValidator::class)->passes(konfigSah()))->toBeTrue();
});

it('menolak schema_version yang tidak dikenal', function (): void {
    expect(aturan(konfigSah(['schema_version' => 2])))->toContain('schema_version');
});

it('menolak section yang tidak terdaftar', function (): void {
    expect(aturan(konfigSah(['sections' => [
        ['key' => 'cover', 'variant' => 'cover-arch', 'order' => 1, 'enabled' => true],
        ['key' => 'ramalan', 'variant' => 'ramalan-kartu', 'order' => 2, 'enabled' => true],
    ]])))->toContain('section_unknown');
});

it('menolak varian yang tidak ada', function (): void {
    expect(aturan(konfigSah(['sections' => [
        ['key' => 'cover', 'variant' => 'cover-hologram', 'order' => 1, 'enabled' => true],
    ]])))->toContain('variant_unknown');
});

it('menolak varian yang sudah dinonaktifkan', function (): void {
    SectionVariant::query()
        ->where('section_key', 'closing')->where('variant_key', 'closing-simple')
        ->update(['is_active' => false]);
    app(SectionRegistry::class)->flush();

    expect(aturan(konfigSah()))->toContain('variant_unknown');
});

it('menolak urutan kembar', function (): void {
    expect(aturan(konfigSah(['sections' => [
        ['key' => 'cover', 'variant' => 'cover-arch', 'order' => 1, 'enabled' => true],
        ['key' => 'closing', 'variant' => 'closing-simple', 'order' => 1, 'enabled' => true],
    ]])))->toContain('order_duplicate');
});

it('mengabaikan urutan kembar di antara section melayang', function (): void {
    expect(aturan(konfigSah(['sections' => [
        ['key' => 'cover', 'variant' => 'cover-arch', 'order' => 1, 'enabled' => true],
        ['key' => 'music', 'variant' => 'music-mini', 'order' => 9, 'enabled' => true],
        ['key' => 'particles', 'variant' => 'particles-petal', 'order' => 9, 'enabled' => true],
    ]])))->not->toContain('order_duplicate');
});

it('menolak tema tanpa sampul', function (): void {
    expect(aturan(konfigSah(['sections' => [
        ['key' => 'closing', 'variant' => 'closing-simple', 'order' => 1, 'enabled' => true],
    ]])))->toContain('cover_missing');
});

it('menganggap sampul yang dimatikan sama dengan tidak ada', function (): void {
    expect(aturan(konfigSah(['sections' => [
        ['key' => 'cover', 'variant' => 'cover-arch', 'order' => 1, 'enabled' => false],
    ]])))->toContain('cover_missing');
});

it('menolak warna yang bukan hex sah', function (): void {
    $config = konfigSah();
    $config['tokens']['color']['accent'] = 'emas';

    expect(aturan($config))->toContain('color_invalid');
});

it('memblokir kontras teks terhadap latar di bawah ambang', function (): void {
    $config = konfigSah();
    $config['tokens']['color']['text'] = '#DDDDDD';

    $temuan = app(PublishValidator::class)->check($config);
    $kontras = collect($temuan)->firstWhere('rule', 'contrast_text_bg');

    expect($kontras['level'])->toBe('blocking');
});

it('memblokir kontras teks tombol di bawah ambang', function (): void {
    $config = konfigSah();
    // Sage lama: putih di atas #8A9A5B hanya 3,06:1.
    $config['tokens']['color']['primary'] = '#8A9A5B';

    $kontras = collect(app(PublishValidator::class)->check($config))
        ->firstWhere('rule', 'contrast_on_primary');

    expect($kontras['level'])->toBe('blocking')
        ->and($kontras['message'])->toContain('3,06');
});

it('mengukur kontras ke latar halaman yang benar-benar dirender', function (): void {
    /*
     * Latar halaman bukan token `bg` melainkan turunannya di stylesheet:
     * color-mix(in srgb, bg 90%, text). Dulu validator mengukur ke `bg`,
     * jadi hasilnya selalu lebih optimistis daripada halaman sungguhan —
     * pada palet bawaan sage-arch teks redup 5,21:1 terhadap `bg` tapi
     * hanya 4,35:1 di tempat ia dipakai, dan audit axe-core menangkapnya
     * sementara validator meluluskannya.
     */
    $kontras = app(Contrast::class);
    $warna = konfigSah()['tokens']['color'];

    $keBg = $kontras->ratio($warna['muted'], $warna['bg']);
    $keLatarHalaman = $kontras->ratio(
        $warna['muted'],
        $kontras->mix($warna['bg'], $warna['text'], 90),
    );

    expect($keBg)->toBeGreaterThan(4.5)
        ->and($keLatarHalaman)->toBeLessThan(4.5);

    // Dan validatorlah yang sekarang memakai angka kedua.
    $temuan = collect(app(PublishValidator::class)->check(konfigSah()))
        ->firstWhere('rule', 'contrast_muted_bg');

    expect($temuan)->not->toBeNull()
        ->and($temuan['level'])->toBe('warning');
});

it('memperingatkan teks aksen yang tidak terbaca di atas latar halaman', function (): void {
    // Emas di atas krem: 1,89:1. Accent dipakai sebagai warna teks di
    // belasan tempat dan dulu tidak pernah diperiksa sama sekali.
    $temuan = collect(app(PublishValidator::class)->check(konfigSah()))
        ->firstWhere('rule', 'contrast_accent_bg');

    expect($temuan)->not->toBeNull()
        ->and($temuan['level'])->toBe('warning')
        // Peringatan saja: tema bawaan harus tetap bisa dipublikasikan.
        ->and(app(PublishValidator::class)->passes(konfigSah()))->toBeTrue();
});

it('mencampur warna seperti color-mix di stylesheet', function (): void {
    $kontras = app(Contrast::class);

    expect($kontras->mix('#FAF7F2', '#2E2A26', 90))->toBe('#E6E3DE')
        ->and($kontras->mix('#FFFFFF', '#000000', 50))->toBe('#808080')
        ->and($kontras->mix('#FFFFFF', '#000000', 100))->toBe('#FFFFFF')
        ->and($kontras->mix('bukan-hex', '#000000', 50))->toBeNull();
});

it('hanya memperingatkan kontras teks redup, tidak memblokir', function (): void {
    $config = konfigSah();
    $config['tokens']['color']['muted'] = '#A9A39B';

    $kontras = collect(app(PublishValidator::class)->check($config))
        ->firstWhere('rule', 'contrast_muted_bg');

    expect($kontras['level'])->toBe('warning')
        ->and(app(PublishValidator::class)->passes($config))->toBeTrue();
});

it('menolak font di luar daftar platform', function (): void {
    $config = konfigSah();
    $config['tokens']['font']['body'] = ['family' => 'Comic Sans MS'];

    expect(aturan($config))->toContain('font_unknown');
});

it('menolak font yang tidak cocok dengan perannya', function (): void {
    $config = konfigSah();
    $config['tokens']['font']['body'] = ['family' => 'Great Vibes'];

    expect(aturan($config))->toContain('font_unknown');
});

it('membiarkan peran font yang kosong', function (): void {
    expect(aturan(konfigSah()))->not->toContain('font_unknown');
});

// ------------------------------------------------------------- endpoint

it('mengirim temuan untuk susunan yang sedang dikerjakan', function (): void {
    $this->actingAs($this->admin)
        ->postJson(route('admin.themes.check', ['sage-arch', 1]), [
            'tokens' => ['color' => ['primary' => '#8A9A5B', 'on_primary' => '#FFFFFF']],
        ])
        ->assertOk()
        ->assertJsonPath('findings.0.rule', 'contrast_on_primary');
});

it('melaporkan hex yang salah ketik apa adanya, bukan menggantinya', function (): void {
    $this->actingAs($this->admin)
        ->postJson(route('admin.themes.check', ['sage-arch', 1]), [
            'tokens' => ['color' => ['accent' => '#ZZZ']],
        ])
        ->assertOk()
        ->assertJsonPath('findings.0.rule', 'color_invalid');
});

// -------------------------------------------------------------- publish

it('menerbitkan draf yang lolos', function (): void {
    publish(['changelog' => 'Versi pertama Sage Arch.'])->assertRedirect();

    $this->draft->refresh();

    expect($this->draft->status)->toBe(VersionStatus::Published)
        ->and($this->draft->changelog)->toBe('Versi pertama Sage Arch.')
        ->and($this->draft->published_at)->not->toBeNull();
});

it('menaikkan tema draf ke katalog saat versi pertamanya terbit', function (): void {
    publish();

    expect($this->theme->refresh()->status)->toBe(ThemeStatus::Published);
});

it('membiarkan tema pensiun tetap pensiun', function (): void {
    $this->theme->forceFill(['status' => ThemeStatus::Retired])->save();

    publish();

    expect($this->theme->refresh()->status)->toBe(ThemeStatus::Retired);
});

it('mengarsipkan versi terbit sebelumnya, bukan menghapusnya', function (): void {
    $lama = ThemeVersion::factory()->for($this->theme)->create([
        'version' => 0,
        'status' => VersionStatus::Published,
        'config' => konfigSah(),
    ]);

    publish();

    expect($lama->refresh()->status)->toBe(VersionStatus::Archived);
});

it('mewajibkan changelog', function (): void {
    publish(['changelog' => ''])->assertSessionHasErrors('changelog');

    expect($this->draft->refresh()->status)->toBe(VersionStatus::Draft);
});

it('menolak publish ketika draf tidak lolos pemeriksaan', function (): void {
    $config = $this->draft->config;
    $config['tokens']['color']['primary'] = '#8A9A5B';
    $this->draft->forceFill(['config' => $config])->save();

    publish()->assertSessionHasErrors('changelog');

    expect($this->draft->refresh()->status)->toBe(VersionStatus::Draft);
});

it('menolak menerbitkan versi yang sudah terbit', function (): void {
    $this->draft->forceFill(['status' => VersionStatus::Published])->save();

    publish()->assertSessionHasErrors('changelog');
});

it('menolak admin yang tidak masuk', function (): void {
    $this->post(route('admin.themes.publish', ['sage-arch', 1]))->assertRedirect(route('login'));
});
