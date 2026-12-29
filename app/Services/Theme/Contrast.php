<?php

declare(strict_types=1);

namespace App\Services\Theme;

/**
 * Rasio kontras WCAG 2.1 antara dua warna hex.
 *
 * Dipakai validator publish: tema yang tidak terbaca adalah cacat produk,
 * bukan selera (dokumen 07 §validasi).
 */
class Contrast
{
    /** Ambang AA untuk teks berukuran normal. */
    public const AA = 4.5;

    /** Ambang AA untuk teks besar (>= 24px, atau 18,66px tebal). */
    public const AA_LARGE = 3.0;

    /** Rasio 1,0 (tidak terbaca) sampai 21,0; null bila salah satu bukan hex. */
    public function ratio(?string $a, ?string $b): ?float
    {
        $la = $this->luminance($a);
        $lb = $this->luminance($b);

        if ($la === null || $lb === null) {
            return null;
        }

        $terang = max($la, $lb);
        $gelap = min($la, $lb);

        return round(($terang + 0.05) / ($gelap + 0.05), 2);
    }

    /**
     * Padanan `color-mix(in srgb, $a {$persen}%, $b)` dari stylesheet.
     *
     * Dibutuhkan karena latar halaman undangan bukan token tema: CSS
     * menurunkannya dengan --uk-bg-page: color-mix(in srgb,
     * var(--uk-color-bg) 90%, var(--uk-color-text)). Validator yang
     * mengukur ke --uk-color-bg mengukur ke warna yang tidak pernah
     * dirender, dan hasilnya selalu sedikit lebih optimistis daripada
     * halaman sungguhan.
     *
     * Dicampur di ruang sRGB tanpa linearisasi, persis seperti
     * color-mix(in srgb, ...) yang dipakai stylesheet.
     */
    public function mix(?string $a, ?string $b, float $persen): ?string
    {
        $ca = $this->channels($a);
        $cb = $this->channels($b);

        if ($ca === null || $cb === null) {
            return null;
        }

        $w = max(0.0, min(1.0, $persen / 100));

        return sprintf(
            '#%02X%02X%02X',
            (int) round($ca[0] * $w + $cb[0] * (1 - $w)),
            (int) round($ca[1] * $w + $cb[1] * (1 - $w)),
            (int) round($ca[2] * $w + $cb[2] * (1 - $w)),
        );
    }

    /** @return array{0: int, 1: int, 2: int}|null */
    private function channels(?string $hex): ?array
    {
        if ($hex === null || preg_match('/^#[0-9A-Fa-f]{6}$/', $hex) !== 1) {
            return null;
        }

        return [
            (int) hexdec(substr($hex, 1, 2)),
            (int) hexdec(substr($hex, 3, 2)),
            (int) hexdec(substr($hex, 5, 2)),
        ];
    }

    public function passes(?string $a, ?string $b, float $ambang = self::AA): bool
    {
        $ratio = $this->ratio($a, $b);

        return $ratio !== null && $ratio >= $ambang;
    }

    /** Luminansi relatif WCAG; null bila bukan hex 6 digit. */
    private function luminance(?string $hex): ?float
    {
        if ($hex === null || preg_match('/^#[0-9A-Fa-f]{6}$/', $hex) !== 1) {
            return null;
        }

        /** @var array{0: int, 1: int, 2: int} $rgb */
        $rgb = sscanf($hex, '#%02x%02x%02x') ?? [0, 0, 0];

        $kanal = array_map(function (int $nilai): float {
            $s = $nilai / 255;

            return $s <= 0.03928 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        return 0.2126 * $kanal[0] + 0.7152 * $kanal[1] + 0.0722 * $kanal[2];
    }
}
