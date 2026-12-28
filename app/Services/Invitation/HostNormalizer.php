<?php

declare(strict_types=1);

namespace App\Services\Invitation;

/**
 * Membersihkan nama host yang diketik orang.
 *
 * Yang ditempel admin jarang berupa nama host bersih: kadang URL penuh
 * dari address bar, kadang ada "www." di depan yang tidak dimaksud,
 * kadang ada titik di ujung. Dibereskan di satu tempat supaya
 * pencocokan Host nanti membandingkan dua bentuk yang sama.
 */
final class HostNormalizer
{
    /** Mengembalikan null bila yang tersisa bukan nama host yang sah. */
    public static function normalize(string $input): ?string
    {
        $host = trim($input);

        if ($host === '') {
            return null;
        }

        // Admin sering menempel URL penuh, bukan nama hostnya saja.
        if (str_contains($host, '://')) {
            $host = (string) parse_url($host, PHP_URL_HOST);
        }

        // Titik di ujung adalah bentuk FQDN absolut dan sah di DNS, tapi
        // tidak pernah muncul di header Host.
        $host = rtrim(trim($host, " \t\n\r\0\x0B/"), '.');

        // Port ikut kalau disalin dari URL pengembangan.
        if (str_contains($host, ':')) {
            $host = (string) strstr($host, ':', before_needle: true);
        }

        $host = mb_strtolower($host);

        /*
         * Nama berhuruf non-ASCII harus jadi punycode: header Host dari
         * peramban selalu dalam bentuk itu, jadi menyimpan bentuk unicode
         * membuat pencocokannya tidak pernah kena.
         */
        if (preg_match('/[^\x20-\x7E]/', $host) === 1) {
            $ascii = idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);

            if ($ascii === false) {
                return null;
            }

            $host = $ascii;
        }

        return self::valid($host) ? $host : null;
    }

    private static function valid(string $host): bool
    {
        if (strlen($host) > 253 || ! str_contains($host, '.')) {
            return false;
        }

        // Alamat IP bukan domain yang bisa dibuktikan lewat TXT.
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return false;
        }

        foreach (explode('.', $host) as $label) {
            if (preg_match('/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$/', $label) !== 1) {
                return false;
            }
        }

        // TLD tidak pernah seluruhnya angka.
        return preg_match('/^[0-9]+$/', (string) array_slice(explode('.', $host), -1)[0]) !== 1;
    }

    /**
     * Host yang tidak boleh diklaim siapa pun.
     *
     * Ini penjaga terpenting di fitur ini. Tanpanya, menambahkan host
     * aplikasi sendiri sebagai domain kustom akan membuat pencocokan
     * Host membelokkan seluruh situs — etalase, dashboard admin dan
     * semuanya — ke satu undangan.
     */
    public static function reserved(string $host): bool
    {
        $app = self::normalize((string) config('app.url'));

        if ($app === null) {
            return false;
        }

        return $host === $app || str_ends_with($host, '.'.$app);
    }
}
