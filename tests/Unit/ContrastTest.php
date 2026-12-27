<?php

declare(strict_types=1);

use App\Services\Theme\Contrast;

beforeEach(function (): void {
    $this->contrast = new Contrast;
});

it('menghitung rasio ekstrem dengan benar', function (): void {
    expect($this->contrast->ratio('#000000', '#FFFFFF'))->toBe(21.0)
        ->and($this->contrast->ratio('#FFFFFF', '#FFFFFF'))->toBe(1.0);
});

it('tidak peduli urutan warnanya', function (): void {
    expect($this->contrast->ratio('#8A9A5B', '#FFFFFF'))
        ->toBe($this->contrast->ratio('#FFFFFF', '#8A9A5B'));
});

it('menolak nilai yang bukan hex enam digit', function (string $nilai): void {
    expect($this->contrast->ratio($nilai, '#FFFFFF'))->toBeNull();
})->with(['#FFF', 'putih', '', '#GGGGGG', '#FFFFFFF']);

it('menganggap warna yang hilang sebagai tidak bisa dinilai', function (): void {
    expect($this->contrast->ratio(null, '#FFFFFF'))->toBeNull()
        ->and($this->contrast->passes(null, '#FFFFFF'))->toBeFalse();
});

it('menilai sage lama gagal dan sage baru lolos untuk teks tombol', function (): void {
    // Alasan warna utama Sage Arch dipertua di Fase 3.6.
    expect($this->contrast->passes('#FFFFFF', '#8A9A5B'))->toBeFalse()
        ->and($this->contrast->passes('#FFFFFF', '#5F6C3C'))->toBeTrue();
});

it('memakai ambang yang lebih longgar untuk teks besar', function (): void {
    expect($this->contrast->passes('#FFFFFF', '#8A9A5B', Contrast::AA_LARGE))->toBeTrue()
        ->and($this->contrast->passes('#FFFFFF', '#8A9A5B', Contrast::AA))->toBeFalse();
});
