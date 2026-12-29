<?php

declare(strict_types=1);

use App\Models\Invitation;
use App\Models\SectionVariant;
use App\Services\Invitation\CssTokenBuilder;
use App\Services\Invitation\RenderContext;
use App\Services\Invitation\RenderContextFactory;
use App\Services\Invitation\SectionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->invitation = Invitation::where('slug', 'sage-arch')->firstOrFail();
    app(SectionRegistry::class)->flush();
});

function konteks(Invitation $invitation): RenderContext
{
    app(SectionRegistry::class)->flush();

    return app(RenderContextFactory::class)->make($invitation->fresh());
}

/** Mengganti satu varian pada konfigurasi tema undangan ini saja. */
function pakaiVarian(Invitation $invitation, string $section, string $variant): void
{
    $config = $invitation->themeVersion->config;

    foreach ($config['sections'] as $i => $definition) {
        if ($definition['key'] === $section) {
            $config['sections'][$i]['variant'] = $variant;
        }
    }

    $invitation->themeVersion->forceFill(['config' => $config])->save();
}

it('mengurutkan section sesuai urutan di konfigurasi tema', function () {
    $keys = collect(konteks($this->invitation)->sections)->pluck('key');

    expect($keys->first())->toBe('cover')
        ->and($keys)->toContain('profile', 'events', 'rsvp');
});

it('memisahkan section melayang dari arus halaman', function () {
    $ctx = konteks($this->invitation);

    expect(collect($ctx->sections)->pluck('key'))->not->toContain('bottomnav')
        ->and(collect($ctx->floating)->pluck('key'))->toContain('bottomnav');
});

it('melewati section yang datanya belum lengkap, bukan menggagalkan render', function () {
    // Galeri butuh foto; hapus fotonya.
    $this->invitation->media()->where('collection', 'gallery')->delete();

    $ctx = konteks($this->invitation);

    expect(collect($ctx->sections)->pluck('key'))->not->toContain('gallery')
        ->and(collect($ctx->skipped)->pluck('reason'))->toContain('missing_data');

    $this->get('/sage-arch')->assertOk();
});

it('melewati varian yang belum aktif', function () {
    SectionVariant::where('section_key', 'gallery')
        ->where('variant_key', 'gallery-grid')
        ->update(['is_active' => false]);

    $ctx = konteks($this->invitation);

    expect(collect($ctx->sections)->pluck('key'))->not->toContain('gallery')
        ->and(collect($ctx->skipped)->pluck('reason'))->toContain('variant_inactive');
});

it('melewati varian yang tidak terdaftar di registry', function () {
    pakaiVarian($this->invitation, 'gallery', 'gallery-entah-apa');

    $ctx = konteks($this->invitation);

    expect(collect($ctx->skipped)->pluck('reason'))->toContain('variant_not_found');
    $this->get('/sage-arch')->assertOk();
});

it('melewati varian yang partial Blade-nya belum dibuat', function () {
    // Varian terdaftar dan aktif, tapi berkas view-nya belum ada. Undangan
    // yang sudah tayang tidak boleh ikut mati karenanya.
    SectionVariant::create([
        'section_key' => 'gallery',
        'variant_key' => 'gallery-belum-dibuat',
        'name' => 'Galeri Belum Dibuat',
        'is_active' => true,
        'supports' => [],
        'default_options' => [],
    ]);

    pakaiVarian($this->invitation, 'gallery', 'gallery-belum-dibuat');

    $ctx = konteks($this->invitation);

    expect(collect($ctx->skipped)->pluck('reason'))->toContain('view_missing');
    $this->get('/sage-arch')->assertOk();
});

it('menggabungkan opsi tema di atas default registry', function () {
    $config = $this->invitation->themeVersion->config;

    foreach ($config['sections'] as $i => $definition) {
        if ($definition['key'] === 'gallery') {
            $config['sections'][$i]['options'] = ['columns' => 3];
        }
    }

    $this->invitation->themeVersion->forceFill(['config' => $config])->save();

    $gallery = collect(konteks($this->invitation)->sections)->firstWhere('key', 'gallery');

    expect($gallery->option('columns'))->toBe(3)
        // Kunci yang tidak disebut tetap memakai default registry.
        ->and($gallery->option('lightbox'))->not->toBeNull();
});

it('menghormati section yang dimatikan tema', function () {
    $config = $this->invitation->themeVersion->config;

    foreach ($config['sections'] as $i => $definition) {
        if ($definition['key'] === 'gallery') {
            $config['sections'][$i]['enabled'] = false;
        }
    }

    $this->invitation->themeVersion->forceFill(['config' => $config])->save();

    expect(collect(konteks($this->invitation)->sections)->pluck('key'))->not->toContain('gallery');
});

it('mengubah token warna jadi custom property beserta nilai rgb-nya', function () {
    $css = app(CssTokenBuilder::class)->build([
        'color' => ['primary' => '#8A9A5B', 'on_primary' => '#FFFFFF'],
        'font' => ['display' => ['family' => 'Cormorant Garamond']],
        'radius' => 'lg',
    ]);

    expect($css)->toContain('--uk-color-primary:#8A9A5B')
        // rgb dipakai untuk rgba() pada lapisan cover
        ->toContain('--uk-rgb-primary:138,154,91')
        // on_primary -> on-primary
        ->toContain('--uk-color-on-primary:#FFFFFF')
        ->toContain('--uk-font-display:"Cormorant Garamond"')
        ->toContain('--uk-radius:16px');
});

it('menolak nilai warna yang bukan hex', function () {
    // Konfigurasi tema bisa diedit admin; nilai aneh tidak boleh bocor ke CSS.
    $css = app(CssTokenBuilder::class)->build([
        'color' => ['primary' => 'red; } body { display:none', 'accent' => '#C9A227'],
    ]);

    expect($css)->not->toContain('display:none')
        ->toContain('--uk-color-accent:#C9A227');
});

it('memakai konfigurasi versi tema yang dipatok, bukan versi terbaru', function () {
    // Undangan dipatok ke theme_version_id; menerbitkan versi baru tidak
    // boleh mengubah undangan yang sudah tayang (dokumen 07).
    $versi = $this->invitation->themeVersion;
    $patokan = $versi->config['tokens']['color']['primary'];

    $baru = $versi->replicate();
    $config = $baru->config;
    $config['tokens']['color']['primary'] = '#FF0000';
    $baru->forceFill(['config' => $config, 'version' => $versi->version + 1])->save();

    expect(konteks($this->invitation)->token('color.primary'))->toBe($patokan);
});

it('menggabungkan override undangan tanpa menghapus token lain', function () {
    // Dibaca dari temanya, bukan ditulis tangan: yang diuji di sini
    // adalah token lain selamat, bukan warnanya kebetulan sekian.
    $aksenAsli = konteks($this->invitation)->token('color.accent');

    $this->invitation->forceFill([
        'theme_overrides' => ['tokens' => ['color' => ['primary' => '#112233']]],
    ])->save();

    $ctx = konteks($this->invitation);

    expect($ctx->token('color.primary'))->toBe('#112233')
        ->and($ctx->token('color.accent'))->toBe($aksenAsli)
        ->and($ctx->sections)->not->toBeEmpty();
});

it('merender ketiga tema bawaan tanpa galat', function (string $slug) {
    $this->get("/{$slug}")->assertOk();
})->with(['sage-arch', 'ivory-minimal', 'gold-luxe']);

it('merender setiap tema dengan setidaknya section inti', function (string $slug) {
    $ctx = konteks(Invitation::where('slug', $slug)->firstOrFail());
    $keys = collect($ctx->sections)->pluck('key');

    expect($keys)->toContain('cover', 'profile', 'events', 'rsvp');
})->with(['sage-arch', 'ivory-minimal', 'gold-luxe']);

it('tidak punya varian aktif tanpa partial Blade', function () {
    // Penjaga: begitu sebuah varian diaktifkan, berkas view-nya harus ada,
    // kalau tidak section itu diam-diam hilang dari undangan.
    $hilang = SectionVariant::where('is_active', true)->get()
        ->reject(fn (SectionVariant $v) => view()->exists($v->viewPath()))
        ->map(fn (SectionVariant $v) => "{$v->section_key}.{$v->variant_key}")
        ->values();

    expect($hilang->all())->toBe([]);
});
