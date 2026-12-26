<?php

declare(strict_types=1);

namespace App\Services\Order;

/**
 * Menyeragamkan nomor WhatsApp ke format 62xxx.
 *
 * Satu orang bisa menulis nomornya sebagai 0812..., +62812..., 62 812...,
 * atau 0812-3456-7890. Tanpa penyeragaman, pencarian pelanggan lewat nomor
 * akan membuat baris ganda untuk orang yang sama.
 */
class PhoneNormalizer
{
    public static function normalize(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        // 0812... -> 62812...
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        // 812... (tanpa awalan apa pun) -> 62812...
        if (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        // Nomor Indonesia: 62 + 9..13 digit.
        return preg_match('/^62\d{9,13}$/', $digits) === 1 ? $digits : null;
    }

    /** Bentuk yang enak dibaca manusia: 0812-3456-7890. */
    public static function display(string $normalized): string
    {
        $local = '0'.substr($normalized, 2);

        return trim(chunk_split($local, 4, '-'), '-');
    }
}
