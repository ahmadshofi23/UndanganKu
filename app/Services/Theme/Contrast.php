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
