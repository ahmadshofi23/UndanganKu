<?php

declare(strict_types=1);

namespace App\Services\Invitation;

use App\Models\Invitation;
use App\Models\SectionVariant;

/**
 * Opsi satu section, seperti yang dilihat partial-nya.
 *
 * Endpoint undangan (ucapan, hadiah) tidak membangun RenderContext —
 * terlalu berat untuk permintaan yang hanya mengembalikan JSON — tapi
 * tetap perlu membaca opsi yang sama. Tanpa tempat bersama ini, kedua
 * sisi akan punya penggabungan opsinya sendiri dan pelan-pelan tidak
 * sepakat: halaman memakai satu nilai, endpointnya memakai nilai lain.
 */
class SectionOptions
{
    public function __construct(private readonly SectionRegistry $registry) {}

    /** Batas yang sama dengan OptionSchema. */
    public const WISHES_PER_PAGE = 10;

    private const WISHES_MIN = 5;

    private const WISHES_MAX = 50;

    /**
     * @param  array<string, mixed>|null  $config  Konfigurasi pengganti.
     *                                             Pratinjau builder merender draf
     *                                             yang belum tersimpan, jadi
     *                                             resolvedConfig() bukan yang dipakai.
     * @return array<string, mixed>
     */
    public function for(Invitation $invitation, string $sectionKey, ?array $config = null): array
    {
        foreach (($config ?? $invitation->resolvedConfig())['sections'] ?? [] as $definition) {
            if (! is_array($definition) || ($definition['key'] ?? null) !== $sectionKey) {
                continue;
            }

            if (($definition['enabled'] ?? true) === false) {
                return [];
            }

            $variant = $this->registry->find($sectionKey, (string) ($definition['variant'] ?? ''));

            return $variant === null ? [] : self::merge($variant, $definition);
        }

        return [];
    }

    /**
     * Berapa ucapan per halaman, sudah dijepit.
     *
     * Tinggal di sini karena dua pemanggil membutuhkannya: halaman
     * pertama dirender server lewat RenderContextFactory, sisanya
     * diambil WishesController. Dulu yang pertama mematok 10 sementara
     * yang kedua tidak membaca opsinya sama sekali.
     *
     * Dijepit karena nilainya datang dari jsonb yang bisa disunting
     * tangan atau tertinggal dari versi tema lama — tanpa itu satu angka
     * nyasar membuat endpoint mengirim seluruh ucapan sekaligus.
     *
     * @param  array<string, mixed>|null  $config
     */
    public function wishesPerPage(Invitation $invitation, ?array $config = null): int
    {
        $nilai = $this->for($invitation, 'wishes', $config)['per_page'] ?? self::WISHES_PER_PAGE;

        if (! is_numeric($nilai)) {
            return self::WISHES_PER_PAGE;
        }

        return max(self::WISHES_MIN, min(self::WISHES_MAX, (int) $nilai));
    }

    /**
     * Default varian ditimpa pilihan tema.
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    public static function merge(SectionVariant $variant, array $definition): array
    {
        $defaults = $variant->default_options ?? [];
        $overrides = $definition['options'] ?? [];

        if (! is_array($overrides)) {
            return $defaults;
        }

        return array_replace($defaults, $overrides);
    }
}
