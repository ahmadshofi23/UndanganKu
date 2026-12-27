<?php

declare(strict_types=1);

namespace App\Services\Theme;

use App\Models\SectionVariant;
use App\Services\Invitation\SectionRegistry;
use App\Services\Invitation\ThemeResolver;

/**
 * Katalog section untuk builder tema.
 *
 * Registry tahu varian mana yang ada; katalog ini yang tahu bagaimana
 * menyajikannya kepada admin — nama Indonesia, urutan baku, dan apa saja
 * yang dibutuhkan section itu dari data pelanggan.
 */
class SectionCatalog
{
    /**
     * Nama yang dibaca admin. Kunci section adalah istilah teknis di
     * konfigurasi; yang muncul di layar tidak boleh ikut teknis.
     *
     * @var array<string, string>
     */
    private const LABELS = [
        'cover' => 'Sampul',
        'opening' => 'Pembuka',
        'profile' => 'Profil Mempelai',
        'countdown' => 'Hitung Mundur',
        'events' => 'Acara',
        'story' => 'Kisah',
        'gallery' => 'Galeri',
        'video' => 'Video',
        'livestream' => 'Siaran Langsung',
        'dresscode' => 'Dress Code',
        'protocol' => 'Protokol Kesehatan',
        'rsvp' => 'Konfirmasi Kehadiran',
        'wishes' => 'Ucapan & Doa',
        'gift' => 'Hadiah',
        'turut_mengundang' => 'Turut Mengundang',
        'instagram_filter' => 'Filter Instagram',
        'closing' => 'Penutup',
        'footer' => 'Kredit',
        'music' => 'Musik Latar',
        'bottomnav' => 'Navigasi Bawah',
        'particles' => 'Partikel',
        'qr_guest' => 'QR Check-in',
        'seating' => 'Nomor Meja',
    ];

    public function __construct(
        private readonly SectionRegistry $registry,
        private readonly OptionSchema $schema,
    ) {}

    public function label(string $sectionKey): string
    {
        return self::LABELS[$sectionKey] ?? $sectionKey;
    }

    /**
     * Section yang boleh dipakai builder, urut menurut urutan baku halaman.
     *
     * Section melayang (musik, navigasi, partikel) tidak punya tempat di
     * urutan halaman, jadi ditaruh di belakang dan ditandai agar builder
     * tidak menawarkan untuk menyeretnya.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $grouped = $this->registry->all()
            ->filter(fn (SectionVariant $v): bool => $v->is_active)
            ->groupBy('section_key');

        $sections = [];

        foreach ($grouped as $sectionKey => $variants) {
            /** @var SectionVariant $first */
            $first = $variants->first();
            $key = (string) $sectionKey;

            $sections[] = [
                'key' => $key,
                'label' => $this->label($key),
                'floating' => $this->registry->isFloating($first),
                'minPhotos' => $first->min_photos,
                'requires' => $this->registry->requirements($first),
                'eventTypes' => $this->registry->eventTypes($first),
                'options' => $this->options($key, $first),
                'unsupportedOptions' => $this->unsupportedOptions($key, $first),
                'variants' => $variants
                    ->map(fn (SectionVariant $v): array => [
                        'value' => $v->variant_key,
                        'label' => $v->name,
                    ])
                    ->values()
                    ->all(),
            ];
        }

        usort($sections, function (array $a, array $b): int {
            if ($a['floating'] !== $b['floating']) {
                return $a['floating'] ? 1 : -1;
            }

            return $this->canonicalIndex($a['key']) <=> $this->canonicalIndex($b['key']);
        });

        return $sections;
    }

    /**
     * Opsi satu section yang punya kontrol di builder.
     *
     * @return array<int, array<string, mixed>>
     */
    public function options(string $sectionKey, ?SectionVariant $variant = null): array
    {
        $variant ??= $this->registry->forSection($sectionKey)->first();

        if ($variant === null) {
            return [];
        }

        $fields = [];

        foreach ($this->declared($variant) as $option) {
            $field = $this->schema->for($sectionKey, $option, $variant->default_options[$option] ?? null);

            if ($field !== null) {
                $fields[] = $field;
            }
        }

        return $fields;
    }

    /**
     * Opsi yang terdaftar tapi belum dibaca engine, disebutkan apa adanya.
     *
     * Menyembunyikannya diam-diam akan membuat daftar di registry dan apa
     * yang terlihat admin menyimpang tanpa ada yang tahu.
     *
     * @return array<int, string>
     */
    public function unsupportedOptions(string $sectionKey, ?SectionVariant $variant = null): array
    {
        $variant ??= $this->registry->forSection($sectionKey)->first();

        if ($variant === null) {
            return [];
        }

        $belum = [];

        foreach ($this->declared($variant) as $option) {
            if (! $this->schema->supported($sectionKey, $option)) {
                $belum[] = $this->schema->unsupportedLabel($sectionKey, $option);
            }
        }

        return $belum;
    }

    /**
     * Opsi yang sah saja, sudah dicocokkan jenisnya.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public function sanitizeOptions(string $sectionKey, array $raw): array
    {
        $bersih = [];

        foreach ($this->options($sectionKey) as $field) {
            if (! array_key_exists($field['key'], $raw)) {
                continue;
            }

            $nilai = $this->schema->coerce($field, $raw[$field['key']]);

            if ($nilai !== null) {
                $bersih[$field['key']] = $nilai;
            }
        }

        return $bersih;
    }

    /** @return array<int, string> */
    private function declared(SectionVariant $variant): array
    {
        $options = data_get($variant->supports, 'options', []);

        return is_array($options) ? array_values(array_filter($options, 'is_string')) : [];
    }

    /**
     * Nama manusiawi sebuah varian; kunci mentahnya bila sudah tidak ada —
     * varian yang dinonaktifkan tetap harus bisa disebut saat membandingkan
     * versi lama dengan versi baru.
     */
    public function variantLabel(string $sectionKey, string $variantKey): string
    {
        $variant = $this->registry->find($sectionKey, $variantKey);

        if ($variant === null) {
            return $variantKey;
        }

        return $variant->name;
    }

    /** Nama manusiawi sebuah opsi; kunci mentahnya bila tidak ada di skema. */
    public function optionLabel(string $sectionKey, string $option): string
    {
        $field = $this->schema->for($sectionKey, $option, null);

        if ($field !== null) {
            return $field['label'];
        }

        $belum = $this->schema->unsupportedLabel($sectionKey, $option);

        return $belum !== '' ? $belum : $option;
    }

    public function knows(string $sectionKey, string $variantKey): bool
    {
        $variant = $this->registry->find($sectionKey, $variantKey);

        return $variant !== null && $variant->is_active;
    }

    /** Section tak dikenal urutan bakunya jatuh ke belakang, bukan ke depan. */
    private function canonicalIndex(string $sectionKey): int
    {
        $index = array_search($sectionKey, ThemeResolver::CANONICAL_ORDER, strict: true);

        return $index === false ? PHP_INT_MAX : $index;
    }
}
