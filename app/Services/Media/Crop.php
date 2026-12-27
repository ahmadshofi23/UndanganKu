<?php

declare(strict_types=1);

namespace App\Services\Media;

/**
 * Satu definisi tentang apa itu potongan yang sah.
 *
 * Portal dan admin sama-sama menerima potongan, dan keduanya harus setuju
 * soal rentang yang diterima. Kalau aturannya ditulis dua kali, cepat atau
 * lambat salah satunya bergeser — dan yang bergeser itu biasanya ketahuan
 * dari foto yang pecah di undangan orang.
 */
final class Crop
{
    /**
     * Potongan paling sempit yang masih masuk akal.
     *
     * Bukan soal selera: varian tidak pernah diperbesar, jadi potongan yang
     * terlalu kecil hanya menghasilkan foto pecah.
     */
    public const MIN = 0.05;

    /**
     * Aturan validasi untuk satu potongan di bawah $prefix.
     *
     * @return array<string, array<int, string>>
     */
    public static function rules(string $prefix): array
    {
        return [
            $prefix => ['nullable', 'array'],
            "{$prefix}.x" => ["required_with:{$prefix}", 'numeric', 'between:0,1'],
            "{$prefix}.y" => ["required_with:{$prefix}", 'numeric', 'between:0,1'],
            "{$prefix}.w" => ["required_with:{$prefix}", 'numeric', 'between:'.self::MIN.',1'],
            "{$prefix}.h" => ["required_with:{$prefix}", 'numeric', 'between:'.self::MIN.',1'],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $raw
     * @return array{x: float, y: float, w: float, h: float}|null
     */
    public static function from(?array $raw): ?array
    {
        if ($raw === null) {
            return null;
        }

        return [
            'x' => (float) $raw['x'],
            'y' => (float) $raw['y'],
            'w' => (float) $raw['w'],
            'h' => (float) $raw['h'],
        ];
    }
}
