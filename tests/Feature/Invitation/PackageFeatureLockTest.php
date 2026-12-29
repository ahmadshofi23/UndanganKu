<?php

declare(strict_types=1);

use App\Enums\MediaCollection;
use App\Enums\MediaType;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Services\Invitation\RenderContext;
use App\Services\Invitation\RenderContextFactory;
use App\Services\Invitation\SectionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    app(SectionRegistry::class)->flush();
});

/**
 * Undangan milik pelanggan dengan paket yang fiturnya ditentukan di sini.
 *
 * Yang dipakai adalah undangan demo yang dilepas dari status demonya:
 * temanya lengkap dan datanya terisi, jadi yang tersisa untuk diuji
 * benar-benar soal paket, bukan soal data yang kurang.
 */
function undanganBerpaket(array $fitur): Invitation
{
    $undangan = Invitation::where('slug', 'sage-arch')->firstOrFail();

    $order = Order::factory()->create([
        'package_id' => Package::factory()->create(['features' => $fitur])->id,
    ]);

    $undangan->forceFill(['is_demo' => false, 'order_id' => $order->id])->save();

    return $undangan->fresh();
}

function renderPaket(Invitation $undangan): RenderContext
{
    app(SectionRegistry::class)->flush();

    return app(RenderContextFactory::class)->make($undangan->fresh());
}

/** Menambahkan satu section ke konfigurasi tema undangan ini. */
function pasangSectionPaket(Invitation $undangan, string $key, string $variant): void
{
    $versi = $undangan->themeVersion;
    $config = $versi->config;
    $config['sections'][] = ['key' => $key, 'variant' => $variant];
    $versi->forceFill(['config' => $config])->save();
}

function kunciSection(array $sections): array
{
    return collect($sections)->pluck('key')->all();
}

/**
 * Lagu latar yang memenuhi syarat section musik.
 *
 * Tanpa ini section musik dilewati karena datanya kurang, bukan karena
 * paketnya — dan uji yang mengharapkannya tayang akan lulus atau gagal
 * karena alasan yang salah.
 */
function pasangLagu(Invitation $undangan): void
{
    $media = $undangan->media()->create([
        'type' => MediaType::Audio,
        'collection' => MediaCollection::Music,
        'disk' => 'public',
        'path' => 'undangan/uji/lagu.mp3',
        'bytes' => 1024,
    ]);

    $undangan->forceFill([
        'settings' => array_replace($undangan->settings ?? [], [
            'music' => ['media_id' => $media->id],
        ]),
    ])->save();
}

// ------------------------------------------------------------------ video

it('menyembunyikan section video dari paket yang tidak membelinya', function (): void {
    $undangan = undanganBerpaket(['video' => false]);
    $undangan->forceFill(['settings' => ['video_url' => 'https://youtu.be/abc123']])->save();
    pasangSectionPaket($undangan, 'video', 'video-thumbnail');

    $ctx = renderPaket($undangan);

    expect(kunciSection($ctx->sections))->not->toContain('video');

    $dilewati = collect($ctx->skipped)->firstWhere('key', 'video');
    expect($dilewati?->reason)->toBe('package_locked');
});

it('menampilkan section video untuk paket yang membelinya', function (): void {
    $undangan = undanganBerpaket(['video' => true]);
    $undangan->forceFill(['settings' => ['video_url' => 'https://youtu.be/abc123']])->save();
    pasangSectionPaket($undangan, 'video', 'video-thumbnail');

    expect(kunciSection(renderPaket($undangan)->sections))->toContain('video');
});

/*
 * Paket yang mengunci video tidak boleh membuat admin mengejar data
 * yang tidak akan menolong: tanpa ini alasannya jadi "data belum
 * lengkap", dan admin akan mengisi video_url yang percuma.
 */
it('menyebut paket, bukan data kurang, saat video dikunci tanpa URL', function (): void {
    $undangan = undanganBerpaket(['video' => false]);
    pasangSectionPaket($undangan, 'video', 'video-thumbnail');

    $dilewati = collect(renderPaket($undangan)->skipped)->firstWhere('key', 'video');

    expect($dilewati?->reason)->toBe('package_locked')
        ->and($dilewati?->message())->toContain('tidak termasuk paket');
});

// ------------------------------------------------------------------ musik

it('mematikan musik latar untuk paket tanpa custom_music', function (): void {
    $ctx = renderPaket(undanganBerpaket(['custom_music' => false]));

    expect(kunciSection($ctx->floating))->not->toContain('music')
        ->and(collect($ctx->skipped)->firstWhere('key', 'music')?->reason)
        ->toBe('package_locked');
});

it('menyalakan musik latar untuk paket dengan custom_music', function (): void {
    $undangan = undanganBerpaket(['custom_music' => true]);
    pasangLagu($undangan);

    expect(kunciSection(renderPaket($undangan)->floating))->toContain('music');
});

// -------------------------------------------------------------- watermark

it('memaksa kredit tampil walau temanya mematikannya', function (): void {
    $undangan = undanganBerpaket(['remove_watermark' => false]);

    $versi = $undangan->themeVersion;
    $config = $versi->config;
    foreach ($config['sections'] as $i => $definisi) {
        if ($definisi['key'] === 'footer') {
            $config['sections'][$i]['options'] = ['show_brand' => false];
        }
    }
    $versi->forceFill(['config' => $config])->save();

    $footer = collect(renderPaket($undangan)->sections)->firstWhere('key', 'footer');

    expect($footer?->options['show_brand'])->toBeTrue();
});

/*
 * Tema dipakai bersama lintas paket, jadi membuang section footer dari
 * satu tema akan menghapus kredit dari setiap undangan yang memakainya —
 * termasuk yang belum membeli penghapusan itu.
 */
it('memasang kredit walau section footer dibuang dari tema', function (): void {
    $undangan = undanganBerpaket(['remove_watermark' => false]);

    $versi = $undangan->themeVersion;
    $config = $versi->config;
    $config['sections'] = array_values(array_filter(
        $config['sections'],
        fn (array $s) => $s['key'] !== 'footer',
    ));
    $versi->forceFill(['config' => $config])->save();

    $sections = renderPaket($undangan)->sections;
    $footer = collect($sections)->firstWhere('key', 'footer');

    expect($footer)->not->toBeNull()
        ->and($footer->options['show_brand'])->toBeTrue()
        // Tempatnya tetap paling akhir, bukan menyelip di tengah halaman.
        ->and(collect($sections)->last()->key)->toBe('footer');
});

it('membiarkan kredit dimatikan oleh paket yang membeli penghapusannya', function (): void {
    $undangan = undanganBerpaket(['remove_watermark' => true]);

    $versi = $undangan->themeVersion;
    $config = $versi->config;
    foreach ($config['sections'] as $i => $definisi) {
        if ($definisi['key'] === 'footer') {
            $config['sections'][$i]['options'] = ['show_brand' => false];
        }
    }
    $versi->forceFill(['config' => $config])->save();

    $footer = collect(renderPaket($undangan)->sections)->firstWhere('key', 'footer');

    expect($footer?->options['show_brand'])->toBeFalse();
});

it('tidak menggandakan footer yang sudah ada di tema', function (): void {
    $undangan = undanganBerpaket(['remove_watermark' => false]);

    expect(collect(renderPaket($undangan)->sections)->where('key', 'footer'))->toHaveCount(1);
});

// ------------------------------------------------------------------ demo

/*
 * Contoh tema di etalase milik platform, bukan pelanggan. Menguncinya ke
 * paket termurah membuat etalase memamerkan sesuatu yang lebih miskin
 * daripada yang dijual.
 */
it('tidak mengunci undangan demo', function (): void {
    $undangan = Invitation::where('slug', 'sage-arch')->firstOrFail();
    expect($undangan->is_demo)->toBeTrue();

    $undangan->order?->package->forceFill([
        'features' => ['custom_music' => false, 'video' => false, 'remove_watermark' => false],
    ])->save();

    pasangLagu($undangan);

    expect(kunciSection(renderPaket($undangan)->floating))->toContain('music');
});

it('tidak mengunci undangan yang belum punya pesanan', function (): void {
    $undangan = Invitation::where('slug', 'sage-arch')->firstOrFail();
    $undangan->forceFill(['is_demo' => false, 'order_id' => null])->save();
    pasangLagu($undangan);

    expect(kunciSection(renderPaket($undangan->fresh())->floating))->toContain('music');
});
