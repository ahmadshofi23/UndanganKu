<?php

declare(strict_types=1);

use App\Models\Invitation;
use App\Models\Order;
use App\Services\Order\SlugAvailability;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('menerima alamat yang belum terpakai', function () {
    $verdict = app(SlugAvailability::class)->check('erna-dimas');

    expect($verdict->available)->toBeTrue()
        ->and($verdict->reason)->toBeNull();
});

it('menolak alamat milik undangan yang sudah ada', function () {
    // Undangan yang sudah terbit menang: slug-nya mungkin sudah tersebar
    // ke ratusan tamu.
    Invitation::factory()->create(['slug' => 'erna-dimas']);

    $verdict = app(SlugAvailability::class)->check('erna-dimas');

    expect($verdict->available)->toBeFalse()
        ->and($verdict->reason)->toBe('taken');
});

it('mencocokkan alamat tanpa memandang huruf besar-kecil', function () {
    Invitation::factory()->create(['slug' => 'erna-dimas']);

    expect(app(SlugAvailability::class)->check('ERNA-DIMAS')->available)->toBeFalse();
});

it('menolak alamat yang sedang dicadangkan pesanan lain', function () {
    Order::factory()->create([
        'requested_slug' => 'erna-dimas',
        'slug_reserved_until' => now()->addHours(10),
    ]);

    expect(app(SlugAvailability::class)->check('erna-dimas')->reason)->toBe('reserved');
});

it('membebaskan kembali alamat yang masa cadangnya habis', function () {
    Order::factory()->create([
        'requested_slug' => 'erna-dimas',
        'slug_reserved_until' => now()->subHour(),
    ]);

    expect(app(SlugAvailability::class)->check('erna-dimas')->available)->toBeTrue();
});

it('menolak alamat yang dipakai aplikasi sendiri', function (string $slug) {
    // Kalau ini lolos, /tema atau /pesan akan tertimpa undangan.
    expect(app(SlugAvailability::class)->check($slug)->reason)->toBe('blocked');
})->with(['tema', 'pesan', 'admin', 'cek-pesanan', 'storage', 'undanganku']);

it('menolak alamat sependek prefiks endpoint undangan', function (string $slug) {
    // `/u/{slug}/rsvp` dan kawan-kawannya hidup di bawah /u. Slug sependek
    // itu tertolak lebih dulu karena panjang minimalnya 3 huruf, jadi
    // alasannya `invalid`, bukan `blocked` — yang penting tetap tertolak.
    expect(app(SlugAvailability::class)->check($slug)->available)->toBeFalse();
})->with(['u', 'uk']);

it('menolak bentuk alamat yang tidak sah', function (string $slug) {
    expect(app(SlugAvailability::class)->check($slug)->reason)->toBe('invalid');
})->with(['ab', 'erna_dimas', 'erna dimas', '-erna', 'erna-', 'Erna@Dimas']);

it('hanya menyarankan alamat yang benar-benar bebas', function () {
    // Saran yang ternyata juga terpakai hanya membuang waktu pelanggan.
    Invitation::factory()->create(['slug' => 'erna-dimas']);
    Invitation::factory()->create(['slug' => 'ernadimas']);

    $suggestions = app(SlugAvailability::class)->check('erna-dimas')->suggestions;

    expect($suggestions)->not->toContain('erna-dimas')
        ->and($suggestions)->not->toContain('ernadimas')
        ->and($suggestions)->toHaveCount(3);

    foreach ($suggestions as $suggestion) {
        expect(app(SlugAvailability::class)->check($suggestion)->available)->toBeTrue();
    }
});

it('melayani pemeriksaan lewat endpoint JSON', function () {
    Invitation::factory()->create(['slug' => 'erna-dimas']);

    $this->getJson(route('api.slug-check', ['slug' => 'erna-dimas']))
        ->assertOk()
        ->assertJsonPath('data.available', false)
        ->assertJsonPath('data.reason', 'taken')
        ->assertJsonCount(3, 'data.suggestions');
});
