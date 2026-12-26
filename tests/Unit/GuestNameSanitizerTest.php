<?php

declare(strict_types=1);

use App\Services\Guest\GuestNameSanitizer;

beforeEach(function () {
    $this->sanitizer = new GuestNameSanitizer;
});

it('membiarkan nama wajar apa adanya', function (string $input) {
    expect($this->sanitizer->sanitize($input))->toBe($input);
})->with([
    'Ahmad Shofi Hasibuan',
    'Bapak H. Soekarno, S.H.',
    "Nur'aini",
    'Siti Rahma-Dewi',
]);

it('membuang HTML dan skrip dari nama', function () {
    expect($this->sanitizer->sanitize('<script>alert(1)</script>Budi'))->toBe('alert1Budi')
        ->and($this->sanitizer->sanitize('<b>Budi</b>'))->toBe('Budi');
});

it('membuang tag yang disamarkan sebagai entity HTML', function () {
    // strip_tags dijalankan dua kali: sebelum dan sesudah entity didekode,
    // supaya &lt;script&gt; tidak lolos menjadi tag sungguhan.
    expect($this->sanitizer->sanitize('&lt;img src=x onerror=alert(1)&gt;'))->toBeNull()
        // strip_tags menyisakan teks di dalam tag; yang penting tidak ada
        // tag yang lolos. Blade tetap meng-escape keluarannya.
        ->and($this->sanitizer->sanitize('&lt;script&gt;jahat&lt;/script&gt;Budi'))->toBe('jahatBudi');
});

it('membuang emoji dan karakter kendali', function () {
    expect($this->sanitizer->sanitize("Budi\u{200B}\u{0007} Santoso"))->toBe('Budi Santoso')
        ->and($this->sanitizer->sanitize('Budi 🎉'))->toBe('Budi');
});

it('merapikan spasi berlebih', function () {
    expect($this->sanitizer->sanitize("   Budi    Santoso \n "))->toBe('Budi Santoso');
});

it('memotong nama yang terlalu panjang', function () {
    expect($this->sanitizer->sanitize(str_repeat('a', 200)))
        ->toHaveLength(GuestNameSanitizer::MAX_LENGTH);
});

it('mengembalikan null bila tidak ada yang tersisa', function (?string $input) {
    expect($this->sanitizer->sanitize($input))->toBeNull();
})->with([null, '', '   ', '🎉🎉', '<<>>']);
