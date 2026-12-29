<?php

declare(strict_types=1);

namespace App\Services\Theme;

/**
 * Token tema: warna, font, radius, bingkai, ornamen, animasi.
 *
 * Seperti OptionSchema, isinya ditentukan oleh apa yang benar-benar dibaca
 * CSS undangan dan CssTokenBuilder — bukan oleh skema di dokumen 07. Dokumen
 * menyebut token yang tidak pernah terpakai, dan memberi kontrol untuk itu
 * berarti memberi tombol yang tidak mengubah apa pun.
 */
class TokenSchema
{
    /**
     * Warna yang punya aturan CSS yang membacanya.
     *
     * `fallback` adalah warna yang benar-benar tampil bila tema tidak
     * menyebutkannya — bukan tebakan. Tanpa ini panel akan menampilkan hitam
     * untuk `on_cover` sementara halaman undangan merendernya putih.
     *
     * @var array<string, array{label: string, fallback: string, hint?: string}>
     */
    private const COLORS = [
        'primary' => ['label' => 'Utama', 'fallback' => '#5F6C3C', 'hint' => 'Tombol, nama mempelai, judul section.'],
        'accent' => ['label' => 'Aksen', 'fallback' => '#7B6318', 'hint' => 'Garis ornamen dan sorotan kecil.'],
        'bg' => ['label' => 'Latar halaman', 'fallback' => '#FAF7F2'],
        'surface' => ['label' => 'Latar kartu', 'fallback' => '#FFFFFF'],
        'text' => ['label' => 'Teks', 'fallback' => '#2E2A26'],
        'muted' => ['label' => 'Teks redup', 'fallback' => '#6B645D', 'hint' => 'Keterangan, label, waktu.'],
        'on_primary' => ['label' => 'Teks di atas warna utama', 'fallback' => '#FFFFFF', 'hint' => 'Dipakai di dalam tombol.'],
        'overlay' => ['label' => 'Lapisan gelap cover', 'fallback' => '#1A1613', 'hint' => 'Warna kabut di atas foto sampul.'],
        // invitation.css: color: var(--uk-color-on-cover, #fff)
        'on_cover' => ['label' => 'Teks di atas cover', 'fallback' => '#FFFFFF', 'hint' => 'Putih bila tema tidak menyebutkannya.'],
    ];

    /**
     * Warna yang disebut dokumen 07 tapi tidak dibaca satu pun aturan CSS.
     *
     * @var array<string, string>
     */
    private const COLORS_UNUSED = [
        'secondary' => 'Sekunder',
    ];

    /**
     * Font yang benar-benar dimuat invitation.css, dengan berat yang ikut
     * dibundel. Memilih keluarga di luar daftar ini berarti peramban diam-diam
     * memakai font cadangan, dan beratnya ditentukan di sini — bukan oleh
     * admin — karena berat yang tidak dibundel tidak akan pernah muncul.
     *
     * @var array<string, array{label: string, weights: array<int, int>, roles: array<int, string>}>
     */
    private const FONTS = [
        'Cormorant Garamond' => [
            'label' => 'Cormorant Garamond (serif klasik)',
            'weights' => [400, 600],
            'roles' => ['display'],
        ],
        'Playfair Display' => [
            'label' => 'Playfair Display (serif tegas)',
            'weights' => [400, 600],
            'roles' => ['display'],
        ],
        'Inter' => [
            'label' => 'Inter (sans-serif)',
            'weights' => [400, 500, 600],
            'roles' => ['display', 'body'],
        ],
        'Great Vibes' => [
            'label' => 'Great Vibes (tulisan tangan)',
            'weights' => [400],
            'roles' => ['script'],
        ],
    ];

    /** @var array<string, array{label: string, hint: string, optional: bool}> */
    public const FONT_ROLES = [
        'display' => [
            'label' => 'Font judul',
            'hint' => 'Nama mempelai, judul section, angka hitung mundur.',
            'optional' => false,
        ],
        'body' => [
            'label' => 'Font teks',
            'hint' => 'Seluruh teks biasa.',
            'optional' => false,
        ],
        'script' => [
            'label' => 'Font tulisan tangan',
            'hint' => 'Pemisah nama dan nama di penutup. Kosong berarti ikut font judul.',
            'optional' => true,
        ],
    ];

    /** @var array<string, string> */
    private const RADIUS = [
        'none' => 'Siku (0px)',
        'sm' => 'Sedikit tumpul (6px)',
        'md' => 'Tumpul (10px)',
        'lg' => 'Membulat (16px)',
        'xl' => 'Sangat membulat (24px)',
    ];

    /** @var array<string, string> */
    private const FRAME = [
        'none' => 'Tanpa bingkai',
        'arch' => 'Lengkung',
        'gold-border' => 'Garis emas',
    ];

    /** @var array<string, string> */
    private const ORNAMENT = [
        'none' => 'Tanpa ornamen',
        'floral-sage' => 'Floral sage',
        'art-deco' => 'Art deco',
    ];

    /** @var array<string, string> */
    private const ANIMATION = [
        'fade' => 'Memudar masuk',
        'fade-up' => 'Memudar sambil naik',
        'none' => 'Tanpa animasi',
    ];

    /**
     * Seluruh bentuk panel token.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return [
            'colors' => array_map(
                fn (string $name): array => [
                    'key' => $name,
                    'label' => self::COLORS[$name]['label'],
                    'fallback' => self::COLORS[$name]['fallback'],
                    'hint' => self::COLORS[$name]['hint'] ?? null,
                ],
                array_keys(self::COLORS),
            ),
            'unusedColors' => array_values(self::COLORS_UNUSED),
            'fontRoles' => array_map(
                fn (string $role): array => [
                    'key' => $role,
                    'label' => self::FONT_ROLES[$role]['label'],
                    'hint' => self::FONT_ROLES[$role]['hint'],
                    'optional' => self::FONT_ROLES[$role]['optional'],
                    'choices' => $this->fontChoices($role, self::FONT_ROLES[$role]['optional']),
                ],
                array_keys(self::FONT_ROLES),
            ),
            'radius' => $this->choices(self::RADIUS),
            'frame' => $this->choices(self::FRAME),
            'ornament' => $this->choices(self::ORNAMENT),
            'animation' => $this->choices(self::ANIMATION),
        ];
    }

    /**
     * Token yang sah saja.
     *
     * Kunci yang tidak dikenal dibuang, dan nilai yang tidak sah dikembalikan
     * ke nilai yang sekarang tersimpan — bukan ke bawaan pabrik — supaya satu
     * isian yang salah tidak menghapus pekerjaan yang sudah benar.
     *
     * @param  array<string, mixed>  $raw
     * @param  array<string, mixed>  $sekarang
     * @return array<string, mixed>
     */
    public function sanitize(array $raw, array $sekarang): array
    {
        $tokens = $sekarang;

        $tokens['color'] = $this->sanitizeColors(
            is_array($raw['color'] ?? null) ? $raw['color'] : [],
            is_array($sekarang['color'] ?? null) ? $sekarang['color'] : [],
        );

        $tokens['font'] = $this->sanitizeFonts(
            is_array($raw['font'] ?? null) ? $raw['font'] : [],
            is_array($sekarang['font'] ?? null) ? $sekarang['font'] : [],
        );

        $tokens['scale'] = [
            'display' => $this->scale($raw['scale']['display'] ?? null, $sekarang['scale']['display'] ?? 1.0),
            'body' => $this->scale($raw['scale']['body'] ?? null, $sekarang['scale']['body'] ?? 1.0),
        ];

        $tokens['radius'] = $this->pilihan(self::RADIUS, $raw['radius'] ?? null, $sekarang['radius'] ?? 'lg');
        $tokens['frame'] = $this->pilihan(self::FRAME, $raw['frame'] ?? null, $sekarang['frame'] ?? 'none');
        $tokens['ornament_set'] = $this->pilihan(self::ORNAMENT, $raw['ornament_set'] ?? null, $sekarang['ornament_set'] ?? 'none');
        $tokens['animation'] = $this->pilihan(self::ANIMATION, $raw['animation'] ?? null, $sekarang['animation'] ?? 'fade');

        return $tokens;
    }

    public function isHex(string $value): bool
    {
        return preg_match('/^#[0-9A-Fa-f]{6}$/', $value) === 1;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  array<string, mixed>  $sekarang
     * @return array<string, string>
     */
    private function sanitizeColors(array $raw, array $sekarang): array
    {
        $colors = [];

        /*
         * Warna yang dokumen sebut tapi CSS tidak baca tetap disimpan apa
         * adanya: membuangnya diam-diam akan menghapus data tema yang sudah
         * ada hanya karena panel ini belum menampilkannya.
         */
        foreach (array_keys(self::COLORS_UNUSED) as $name) {
            if (isset($sekarang[$name]) && is_string($sekarang[$name])) {
                $colors[$name] = $sekarang[$name];
            }
        }

        foreach (array_keys(self::COLORS) as $name) {
            $baru = $raw[$name] ?? null;

            if (is_string($baru) && $this->isHex($baru)) {
                $colors[$name] = strtoupper($baru);

                continue;
            }

            if (isset($sekarang[$name]) && is_string($sekarang[$name])) {
                $colors[$name] = $sekarang[$name];
            }
        }

        return $colors;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  array<string, mixed>  $sekarang
     * @return array<string, array{family: string, weights: array<int, int>}|null>
     */
    private function sanitizeFonts(array $raw, array $sekarang): array
    {
        $fonts = [];

        foreach (self::FONT_ROLES as $role => $meta) {
            $family = $raw[$role]['family'] ?? $raw[$role] ?? null;

            if ($family === '' || $family === null) {
                // Peran wajib tidak boleh dikosongkan; yang opsional boleh.
                $fonts[$role] = $meta['optional'] ? null : $this->fontSekarang($sekarang, $role);

                continue;
            }

            if (! is_string($family) || ! $this->fontCocok($role, $family)) {
                $fonts[$role] = $this->fontSekarang($sekarang, $role);

                continue;
            }

            // Berat selalu diambil dari daftar platform: berat yang tidak
            // dibundel tidak akan pernah muncul betapapun rapinya ditulis.
            $fonts[$role] = ['family' => $family, 'weights' => self::FONTS[$family]['weights']];
        }

        return $fonts;
    }

    /**
     * @param  array<string, mixed>  $sekarang
     * @return array{family: string, weights: array<int, int>}|null
     */
    private function fontSekarang(array $sekarang, string $role): ?array
    {
        $family = data_get($sekarang, "{$role}.family");

        if (! is_string($family) || ! isset(self::FONTS[$family])) {
            return null;
        }

        return ['family' => $family, 'weights' => self::FONTS[$family]['weights']];
    }

    /**
     * Nama manusiawi sebuah pilihan gaya; nilai mentahnya bila tidak dikenal.
     *
     * Halaman banding versi berbicara dalam bahasa panel token, bukan dalam
     * kunci konfigurasi: "Lengkung → Garis emas", bukan "arch → gold-border".
     */
    public function styleLabel(string $token, mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $peta = match ($token) {
            'radius' => self::RADIUS,
            'frame' => self::FRAME,
            'ornament_set' => self::ORNAMENT,
            'animation' => self::ANIMATION,
            default => [],
        };

        $kunci = is_string($value) ? $value : (string) $value;

        return $peta[$kunci] ?? $kunci;
    }

    /**
     * Nama manusiawi tiap warna, dipakai saat membandingkan dua versi.
     *
     * @return array<string, string>
     */
    public function colorLabels(): array
    {
        return array_map(
            fn (array $meta): string => $meta['label'],
            self::COLORS,
        );
    }

    /** Dipakai validator publish (aturan 8 dokumen 07). */
    public function fontTersedia(string $role, string $family): bool
    {
        return $this->fontCocok($role, $family);
    }

    private function fontCocok(string $role, string $family): bool
    {
        return isset(self::FONTS[$family])
            && in_array($role, self::FONTS[$family]['roles'], strict: true);
    }

    /** @return array<int, array{value: string, label: string}> */
    private function fontChoices(string $role, bool $optional): array
    {
        $choices = $optional ? [['value' => '', 'label' => 'Tidak dipakai']] : [];

        foreach (self::FONTS as $family => $meta) {
            if (in_array($role, $meta['roles'], strict: true)) {
                $choices[] = ['value' => $family, 'label' => $meta['label']];
            }
        }

        return $choices;
    }

    /**
     * @param  array<string, string>  $daftar
     * @return array<int, array{value: string, label: string}>
     */
    private function choices(array $daftar): array
    {
        return array_map(
            fn (string $value, string $label): array => ['value' => $value, 'label' => $label],
            array_keys($daftar),
            array_values($daftar),
        );
    }

    /** @param array<string, string> $daftar */
    private function pilihan(array $daftar, mixed $nilai, mixed $cadangan): string
    {
        if (is_string($nilai) && isset($daftar[$nilai])) {
            return $nilai;
        }

        return is_string($cadangan) && isset($daftar[$cadangan])
            ? $cadangan
            : (string) array_key_first($daftar);
    }

    /** Skala tipografi dijepit: di luar 0,85–1,25 tata letaknya pecah. */
    private function scale(mixed $nilai, mixed $cadangan): float
    {
        $angka = is_numeric($nilai) ? (float) $nilai : (is_numeric($cadangan) ? (float) $cadangan : 1.0);

        return round(min(1.25, max(0.85, $angka)), 2);
    }
}
