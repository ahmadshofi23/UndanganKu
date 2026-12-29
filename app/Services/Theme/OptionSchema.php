<?php

declare(strict_types=1);

namespace App\Services\Theme;

/**
 * Bentuk tiap opsi section: jenis kontrolnya, labelnya, dan nilai yang sah.
 *
 * Registry hanya menyimpan nama opsi dan nilai bawaannya — dari situ saja
 * panel tidak tahu bedanya "bottom" sebagai salah satu dari tiga pilihan
 * dengan "bottom" sebagai teks bebas. Daftar pilihannya diambil dari apa
 * yang benar-benar dibaca partial Blade dan CSS undangan, bukan dari
 * kemungkinan yang terbayangkan.
 */
class OptionSchema
{
    /**
     * Opsi yang terdaftar di registry tapi belum dibaca engine.
     *
     * Dibiarkan ada karena memang akan dikerjakan, tapi tidak diberi kontrol:
     * tombol yang tidak mengubah apa pun lebih buruk daripada tidak ada
     * tombol — admin akan memakainya, lalu heran kenapa undangannya sama saja.
     *
     * @var array<int, string>
     */

    /**
     * Definisi per `section.option`, dengan cadangan per nama opsi.
     *
     * @var array<string, array<string, mixed>>
     */
    private const SCHEMA = [
        // ---------------------------------------------------------- cover
        'cover.overlay_opacity' => [
            'type' => 'range', 'label' => 'Kepekatan lapisan gelap',
            'min' => 0, 'max' => 0.8, 'step' => 0.05,
            'hint' => 'Makin pekat, makin terbaca teks di atas foto.',
        ],
        'cover.overlay_gradient' => [
            'type' => 'select', 'label' => 'Arah lapisan',
            'choices' => [
                'bottom' => 'Gelap di bawah',
                'top' => 'Gelap di atas',
                'full' => 'Rata seluruh foto',
                'none' => 'Tanpa lapisan',
            ],
        ],
        'cover.text_align' => [
            'type' => 'select', 'label' => 'Perataan teks',
            'choices' => ['left' => 'Kiri', 'center' => 'Tengah', 'right' => 'Kanan'],
        ],
        'cover.show_scroll_hint' => ['type' => 'bool', 'label' => 'Tampilkan petunjuk gulir'],
        'cover.button_label' => ['type' => 'text', 'label' => 'Teks tombol buka'],
        'cover.salutation_label' => ['type' => 'text', 'label' => 'Sapaan di atas nama tamu'],
        'cover.date_format' => [
            'type' => 'select', 'label' => 'Format tanggal',
            'choices' => [
                'long' => 'Sabtu, 12 Juni 2027',
                'medium' => '12 Juni 2027',
                'numeric' => '12.06.2027',
            ],
        ],

        // -------------------------------------------------------- opening
        'opening.preset' => [
            'type' => 'select', 'label' => 'Kutipan bawaan',
            'choices' => [
                'custom' => 'Tulis sendiri',
                'qs_arrum_21' => 'QS. Ar-Rum: 21',
                'qs_adzariyat_49' => 'QS. Adz-Dzariyat: 49',
            ],
            'hint' => 'Teks dari data pelanggan selalu menang atas pilihan ini.',
        ],
        'opening.show_source' => ['type' => 'bool', 'label' => 'Tampilkan sumber kutipan'],
        'opening.italic' => ['type' => 'bool', 'label' => 'Miringkan teks'],

        // -------------------------------------------------------- profile
        'profile.photo_shape' => [
            'type' => 'select', 'label' => 'Bentuk foto',
            'choices' => [
                'arch' => 'Lengkung', 'circle' => 'Lingkaran',
                'rounded' => 'Sudut tumpul', 'square' => 'Persegi', 'none' => 'Tanpa foto',
            ],
        ],
        'profile.show_parents' => ['type' => 'bool', 'label' => 'Tampilkan nama orang tua'],
        'profile.show_instagram' => ['type' => 'bool', 'label' => 'Tampilkan tautan Instagram'],
        'profile.order' => [
            'type' => 'select', 'label' => 'Urutan mempelai',
            'choices' => ['bride_first' => 'Mempelai wanita dulu', 'groom_first' => 'Mempelai pria dulu'],
        ],
        'profile.separator' => [
            'type' => 'select', 'label' => 'Pemisah nama',
            'choices' => ['ampersand' => '&', 'heart' => '♥', 'dot' => '•', 'none' => 'Tanpa pemisah'],
        ],

        // ------------------------------------------------------ countdown
        'countdown.show_calendar_button' => ['type' => 'bool', 'label' => 'Tampilkan tombol simpan ke kalender'],
        'countdown.ongoing_text' => ['type' => 'text', 'label' => 'Teks saat acara berlangsung'],
        'countdown.finished_text' => ['type' => 'text', 'label' => 'Teks setelah acara selesai'],

        // --------------------------------------------------------- events
        'events.show_map' => ['type' => 'bool', 'label' => 'Tampilkan peta lokasi'],
        'events.map_style' => [
            'type' => 'select', 'label' => 'Bentuk peta',
            'choices' => ['static_image' => 'Gambar peta + tautan', 'link_only' => 'Tautan saja'],
            'hint' => 'Gambar peta hanya muncul bila petanya sudah diambil saat data masuk.',
        ],
        'events.show_add_to_cal' => ['type' => 'bool', 'label' => 'Tampilkan tombol simpan ke kalender'],
        'events.time_format' => [
            'type' => 'select', 'label' => 'Format jam',
            'choices' => ['24h' => '19.00', '12h' => '7.00 malam'],
        ],

        // -------------------------------------------------------- gallery
        'gallery.columns' => [
            'type' => 'select', 'label' => 'Jumlah kolom',
            'choices' => [2 => '2 kolom', 3 => '3 kolom'],
        ],
        'gallery.aspect' => [
            'type' => 'select', 'label' => 'Rasio foto',
            'choices' => [
                'portrait' => 'Potret (3:4)', 'square' => 'Persegi (1:1)',
                'landscape' => 'Lanskap (4:3)', 'auto' => 'Ikut foto aslinya',
            ],
        ],
        'gallery.lightbox' => ['type' => 'bool', 'label' => 'Foto bisa dibuka besar'],
        'gallery.max_visible' => [
            'type' => 'number', 'label' => 'Foto yang ditampilkan', 'min' => 1, 'max' => 30,
            'hint' => 'Hanya berlaku pada varian Grid.',
        ],

        // ----------------------------------------------------------- rsvp
        'rsvp.show_headcount' => ['type' => 'bool', 'label' => 'Tanyakan jumlah yang hadir'],
        'rsvp.show_message' => ['type' => 'bool', 'label' => 'Sediakan kolom pesan'],
        'rsvp.allow_ragu' => ['type' => 'bool', 'label' => 'Sediakan pilihan "Masih ragu"'],
        'rsvp.success_text' => ['type' => 'text', 'label' => 'Pesan setelah konfirmasi terkirim'],
        'rsvp.closed_text' => ['type' => 'text', 'label' => 'Teks saat konfirmasi ditutup'],

        // --------------------------------------------------------- wishes
        'wishes.per_page' => ['type' => 'number', 'label' => 'Ucapan per halaman', 'min' => 5, 'max' => 50],
        'wishes.show_attendance' => ['type' => 'bool', 'label' => 'Tampilkan status kehadiran'],
        'wishes.show_count' => ['type' => 'bool', 'label' => 'Tampilkan jumlah ucapan'],
        'wishes.max_height' => [
            'type' => 'number', 'label' => 'Tinggi maksimal daftar', 'min' => 200, 'max' => 1200,
            'suffix' => 'px', 'hint' => 'Daftar lebih panjang dari ini bisa digulir di tempat.',
        ],

        // ----------------------------------------------------------- gift
        'gift.trigger_label' => ['type' => 'text', 'label' => 'Teks tombol'],
        'gift.intro_text' => ['type' => 'textarea', 'label' => 'Kalimat pengantar'],
        'gift.show_address' => ['type' => 'bool', 'label' => 'Tampilkan alamat kirim hadiah'],

        // -------------------------------------------------------- closing
        'closing.text' => ['type' => 'textarea', 'label' => 'Teks penutup'],

        // --------------------------------------------------------- footer
        'footer.show_brand' => ['type' => 'bool', 'label' => 'Tampilkan kredit UndanganKu'],

        // ---------------------------------------------------------- story
        'story.show_dates' => ['type' => 'bool', 'label' => 'Tampilkan tanggal tiap babak'],
        'story.line_style' => [
            'type' => 'select', 'label' => 'Gaya garis linimasa',
            'choices' => ['dashed' => 'Putus-putus', 'solid' => 'Menerus', 'none' => 'Tanpa garis'],
        ],

        // -------------------------------------------------------- seating
        'seating.label' => ['type' => 'text', 'label' => 'Judul badge'],

        // ------------------------------------------------------- qr_guest
        'qr_guest.show_instruction' => [
            'type' => 'bool', 'label' => 'Tampilkan petunjuk pemakaian',
        ],

        // ------------------------------------------------------ dresscode
        'dresscode.show_swatches' => ['type' => 'bool', 'label' => 'Tampilkan contoh warna'],

        // ----------------------------------------------- turut_mengundang
        'turut_mengundang.title' => ['type' => 'text', 'label' => 'Judul section'],
        'turut_mengundang.columns' => [
            'type' => 'select', 'label' => 'Jumlah kolom',
            'choices' => [1 => '1 kolom', 2 => '2 kolom'],
        ],

        // ----------------------------------------------------- livestream
        'livestream.platform_label' => ['type' => 'bool', 'label' => 'Tampilkan nama platform'],
        'livestream.show_schedule' => ['type' => 'bool', 'label' => 'Tampilkan jadwal siaran'],

        // ----------------------------------------------- instagram_filter
        'instagram_filter.label' => ['type' => 'text', 'label' => 'Teks tombol'],

        // ---------------------------------------------------------- music
        'music.position' => [
            'type' => 'select', 'label' => 'Posisi tombol',
            'choices' => [
                'bottom-right' => 'Kanan bawah', 'bottom-left' => 'Kiri bawah',
                'top-right' => 'Kanan atas',
            ],
        ],
        'music.loop' => ['type' => 'bool', 'label' => 'Ulang terus'],

        // ------------------------------------------------------ bottomnav
        'bottomnav.items' => [
            'type' => 'sections', 'label' => 'Tujuan navigasi', 'max' => 5,
            'hint' => 'Maksimal 5. Tujuan yang sectionnya tidak terpasang dilewati sendiri.',
        ],
        'bottomnav.show_labels' => ['type' => 'bool', 'label' => 'Tampilkan nama di bawah ikon'],
        'bottomnav.position' => [
            'type' => 'select', 'label' => 'Posisi',
            'choices' => ['bottom' => 'Bawah layar', 'pill' => 'Pil melayang'],
        ],

        // ------------------------------------------------------ particles
        'particles.density' => [
            'type' => 'select', 'label' => 'Kerapatan',
            'choices' => ['low' => 'Sedikit (7)', 'medium' => 'Sedang (12)', 'high' => 'Banyak (18)'],
            'hint' => 'Partikel otomatis dimatikan di layar sangat sempit dan saat gerak dikurangi.',
        ],
    ];

    public function supported(string $sectionKey, string $option): bool
    {
        return ! in_array("{$sectionKey}.{$option}", self::belumDidukung(), strict: true)
            && isset(self::SCHEMA["{$sectionKey}.{$option}"]);
    }

    /**
     * Opsi yang ada di SCHEMA tapi belum dibaca engine.
     *
     * Panel builder menyembunyikannya dan SectionCatalog melaporkannya
     * ke admin sebagai "belum didukung", supaya tidak ada kontrol yang
     * bisa diubah tapi tidak mengubah apa pun.
     *
     * Kosong sejak 30 Desember 2026: `wishes.per_page` dan
     * `gift.show_address` disambungkan ke engine sehari sebelumnya tapi
     * tertinggal di daftar ini, jadi panelnya tetap menyembunyikan dua
     * kontrol yang sebenarnya sudah bekerja. Daftarnya dipertahankan
     * karena opsi baru biasanya masuk SCHEMA lebih dulu daripada ke
     * engine.
     *
     * @return list<string>
     */
    private static function belumDidukung(): array
    {
        return [];
    }

    /**
     * Bentuk satu opsi, atau null bila engine belum membacanya.
     *
     * @return array<string, mixed>|null
     */
    public function for(string $sectionKey, string $option, mixed $default): ?array
    {
        if (! $this->supported($sectionKey, $option)) {
            return null;
        }

        $schema = self::SCHEMA["{$sectionKey}.{$option}"];

        return [
            'key' => $option,
            'type' => $schema['type'],
            'label' => $schema['label'],
            'hint' => $schema['hint'] ?? null,
            'default' => $default,
            'choices' => isset($schema['choices'])
                ? array_map(
                    fn (mixed $k, string $v): array => ['value' => $k, 'label' => $v],
                    array_keys($schema['choices']),
                    array_values($schema['choices']),
                )
                : null,
            'min' => $schema['min'] ?? null,
            'max' => $schema['max'] ?? null,
            'step' => $schema['step'] ?? null,
            'suffix' => $schema['suffix'] ?? null,
        ];
    }

    /**
     * Nilai yang sah untuk satu kontrol, atau null bila harus ditolak.
     *
     * Nilai di luar jangkauan dijepit, bukan ditolak: angka yang meleset
     * sedikit dari slider tidak layak menggagalkan penyimpanan seluruh
     * susunan section. Nilai yang jenisnya salah sama sekali dibuang, dan
     * section itu kembali memakai bawaan varian.
     *
     * @param  array<string, mixed>  $field
     */
    public function coerce(array $field, mixed $value): mixed
    {
        return match ($field['type']) {
            'bool' => is_bool($value) ? $value : null,
            'text' => $this->teks($value, 200),
            'textarea' => $this->teks($value, 1000),
            'select' => $this->pilihan($field, $value),
            'number' => $this->angka($field, $value, bulat: true),
            'range' => $this->angka($field, $value, bulat: false),
            'sections' => $this->daftarSection($field, $value),
            default => null,
        };
    }

    private function teks(mixed $value, int $max): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    /** @param array<string, mixed> $field */
    private function pilihan(array $field, mixed $value): mixed
    {
        /** @var array<int, array{value: mixed, label: string}> $choices */
        $choices = $field['choices'] ?? [];

        foreach ($choices as $choice) {
            // Longgar dengan sengaja: pilihan berangka datang dari JSON
            // sebagai string, dan 2 dengan "2" adalah pilihan yang sama.
            if ($choice['value'] == $value) {
                return $choice['value'];
            }
        }

        return null;
    }

    /** @param array<string, mixed> $field */
    private function angka(array $field, mixed $value, bool $bulat): int|float|null
    {
        if (! is_numeric($value)) {
            return null;
        }

        $angka = $bulat ? (int) round((float) $value) : (float) $value;
        $min = $field['min'] ?? null;
        $max = $field['max'] ?? null;

        if (is_numeric($min)) {
            $angka = max($angka, $bulat ? (int) $min : (float) $min);
        }

        if (is_numeric($max)) {
            $angka = min($angka, $bulat ? (int) $max : (float) $max);
        }

        return $angka;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<int, string>|null
     */
    private function daftarSection(array $field, mixed $value): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        $keys = array_values(array_unique(array_filter($value, 'is_string')));
        $max = $field['max'] ?? null;

        return is_int($max) ? array_slice($keys, 0, $max) : $keys;
    }

    /** Label opsi yang belum didukung, untuk diberitahukan apa adanya. */
    public function unsupportedLabel(string $sectionKey, string $option): string
    {
        return self::SCHEMA["{$sectionKey}.{$option}"]['label'] ?? $option;
    }
}
