<?php

declare(strict_types=1);

namespace App\Services\Guest;

/**
 * Nama tamu mentah dari ?to= tidak pernah disimpan ke database, tapi tetap
 * ditampilkan. Disanitasi dulu: tag HTML, emoji, dan karakter kendali dibuang
 * (dokumen 12 §4).
 */
class GuestNameSanitizer
{
    public const MAX_LENGTH = 60;

    public function sanitize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $value = strip_tags($raw);
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = strip_tags($value);

        // Buang karakter kendali
        $value = preg_replace('/[\p{C}]+/u', '', $value) ?? '';

        // Hanya huruf, angka, spasi, titik, koma, apostrof, dan tanda hubung
        $value = preg_replace("/[^\p{L}\p{N} .,'\-]+/u", '', $value) ?? '';

        $value = preg_replace('/\s+/u', ' ', $value) ?? '';
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return mb_substr($value, 0, self::MAX_LENGTH);
    }
}
