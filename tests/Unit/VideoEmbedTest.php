<?php

declare(strict_types=1);

use App\Services\Invitation\VideoEmbed;

beforeEach(function () {
    $this->embed = new VideoEmbed;
});

it('mengenali berbagai bentuk URL YouTube', function (string $url) {
    $result = $this->embed->parse($url);

    expect($result)->not->toBeNull()
        ->and($result['provider'])->toBe('youtube')
        ->and($result['id'])->toBe('dQw4w9WgXcQ')
        // nocookie: tidak menanam cookie pelacak sebelum tamu menekan putar.
        ->and($result['embed'])->toStartWith('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ');
})->with([
    'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
    'https://youtu.be/dQw4w9WgXcQ',
    'https://www.youtube.com/embed/dQw4w9WgXcQ',
    'https://www.youtube.com/shorts/dQw4w9WgXcQ',
    'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=42s',
]);

it('mengenali URL Vimeo', function () {
    $result = $this->embed->parse('https://vimeo.com/123456789');

    expect($result['provider'])->toBe('vimeo')
        ->and($result['embed'])->toBe('https://player.vimeo.com/video/123456789?dnt=1');
});

it('menolak URL yang bukan video atau bukan dari penyedia yang dikenal', function (?string $url) {
    expect($this->embed->parse($url))->toBeNull();
})->with([
    null,
    '',
    '   ',
    'bukan-url',
    'https://contoh.test/video.mp4',
    'https://youtube.com/watch',
    // Host asing yang mengandung nama penyedia tidak boleh lolos jadi embed.
    'https://vimeo.com/bukan-angka',
]);

it('tidak meloloskan id yang bentuknya mencurigakan', function (string $url) {
    // Id dipakai langsung di src iframe, jadi yang tidak berbentuk id ditolak,
    // bukan dibersihkan sebagian.
    expect($this->embed->parse($url))->toBeNull();
})->with([
    'https://www.youtube.com/watch?v=abc',
    'https://www.youtube.com/watch?v='.str_repeat('a', 40),
    'https://www.youtube.com/watch?v=abc/../def',
]);
