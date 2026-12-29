<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\ThemeController;
use App\Models\ThemeVersion;
use App\Services\Theme\Contrast;
use App\Services\Theme\PublishValidator;
use App\Services\Theme\TokenSchema;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * Kontras tema sempat hanyut tanpa ada yang menyadarinya: emas #C9A227
 * cuma 1,89:1 di atas bg_page, dan handle Instagram mempelai praktis
 * tidak terbaca di atas krem. Yang menyesatkan, bg_page bukan bg mentah
 * melainkan campuran bg dengan teks 90% — jauh lebih gelap — jadi warna
 * yang kelihatan aman saat diukur terhadap bg ternyata gagal.
 *
 * Margin yang dipakai sekarang tipis (4,51:1 dan 4,55:1) demi menjaga
 * warna setua mungkin. Test inilah yang membuat margin setipis itu aman
 * dipakai: sentuh ambangnya, build jatuh.
 */

beforeEach(fn () => $this->seed());

it('menerbitkan setiap tema bawaan tanpa satu pun keluhan validator', function (): void {
    $validator = app(PublishValidator::class);

    foreach (ThemeVersion::with('theme')->get() as $version) {
        expect($validator->check($version->config))
            ->toBe([], "Tema {$version->theme->slug} versi {$version->version} punya keluhan kontras.");
    }
});

/*
 * Tema yang baru dibuat lewat tombol "Buat Tema" pernah lahir dengan
 * galat PEMBLOKIR: primary #8A9A5B memberi teks tombol 3,06:1, jadi
 * tema itu tidak akan pernah bisa diterbitkan sampai adminnya menebak
 * sendiri warna mana yang salah. Tidak ketahuan karena ketiga tema
 * bawaan datang dari seeder, bukan dari tombol itu.
 */
it('melahirkan tema baru yang langsung bisa diterbitkan', function (): void {
    $starter = (new ReflectionMethod(ThemeController::class, 'starterConfig'))
        ->invoke(app(ThemeController::class));

    expect(app(PublishValidator::class)->check($starter))->toBe([]);
});

/*
 * Nilai cadangan dipakai ketika sebuah token hilang dari config. Kalau
 * cadangannya sendiri gagal kontras, token yang hilang diam-diam
 * menurunkan keterbacaan alih-alih menjaganya.
 */
it('memakai nilai cadangan yang lolos ambang kontras', function (): void {
    $contrast = app(Contrast::class);
    $fallback = array_column(app(TokenSchema::class)->all()['colors'], 'fallback', 'key');

    $bgPage = $contrast->mix($fallback['bg'], $fallback['text'], 90);

    expect($contrast->passes($fallback['accent'], $bgPage))->toBeTrue()
        ->and($contrast->passes($fallback['muted'], $bgPage))->toBeTrue()
        ->and($contrast->passes($fallback['on_primary'], $fallback['primary']))->toBeTrue();
});
