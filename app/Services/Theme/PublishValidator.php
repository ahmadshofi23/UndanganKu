<?php

declare(strict_types=1);

namespace App\Services\Theme;

use App\Services\Invitation\SectionRegistry;

/**
 * Sembilan aturan publish dokumen 07, ditambah peringatan yang tidak
 * memblokir.
 *
 * Yang memblokir hanya yang membuat undangan rusak atau tidak terbaca.
 * Peringatan disampaikan tapi tidak menghentikan siapa pun: keputusan
 * selera tetap milik admin.
 */
class PublishValidator
{
    public const SCHEMA_VERSION = 1;

    public function __construct(
        private readonly SectionRegistry $registry,
        private readonly SectionCatalog $catalog,
        private readonly TokenSchema $tokens,
        private readonly Contrast $contrast,
    ) {}

    /**
     * @param  array<string, mixed>  $config
     * @return array<int, array{rule: string, level: string, message: string}>
     */
    public function check(array $config): array
    {
        return [
            ...$this->checkSchema($config),
            ...$this->checkSections($config),
            ...$this->checkColors($config),
            ...$this->checkFonts($config),
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<int, array{rule: string, level: string, message: string}>
     */
    public function blocking(array $config): array
    {
        return array_values(array_filter(
            $this->check($config),
            fn (array $t): bool => $t['level'] === 'blocking',
        ));
    }

    /** @param array<string, mixed> $config */
    public function passes(array $config): bool
    {
        return $this->blocking($config) === [];
    }

    /**
     * Aturan 9.
     *
     * @param  array<string, mixed>  $config
     * @return array<int, array{rule: string, level: string, message: string}>
     */
    private function checkSchema(array $config): array
    {
        $versi = $config['schema_version'] ?? null;

        if ($versi === self::SCHEMA_VERSION) {
            return [];
        }

        return [$this->masalah(
            'schema_version',
            'blocking',
            'schema_version '.json_encode($versi).' tidak dikenal engine; yang didukung '.self::SCHEMA_VERSION.'.',
        )];
    }

    /**
     * Aturan 1–4.
     *
     * @param  array<string, mixed>  $config
     * @return array<int, array{rule: string, level: string, message: string}>
     */
    private function checkSections(array $config): array
    {
        $temuan = [];
        $sections = is_array($config['sections'] ?? null) ? $config['sections'] : [];
        $orders = [];
        $adaCover = false;

        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }

            $key = (string) ($section['key'] ?? '');
            $variant = (string) ($section['variant'] ?? '');
            $aktif = ($section['enabled'] ?? true) !== false;

            // Aturan 1
            if ($this->registry->forSection($key)->isEmpty()) {
                $temuan[] = $this->masalah(
                    'section_unknown',
                    'blocking',
                    "Section \"{$key}\" tidak terdaftar di registry.",
                );

                continue;
            }

            // Aturan 2
            if (! $this->catalog->knows($key, $variant)) {
                $temuan[] = $this->masalah(
                    'variant_unknown',
                    'blocking',
                    "Varian \"{$variant}\" untuk {$this->catalog->label($key)} tidak ada atau sudah dinonaktifkan.",
                );

                continue;
            }

            if ($key === 'cover' && $aktif) {
                $adaCover = true;
            }

            /*
             * Section melayang memang tidak punya urutan, jadi angka kembar
             * di antara mereka tidak berarti apa-apa.
             */
            $variantModel = $this->registry->find($key, $variant);

            if ($variantModel !== null && ! $this->registry->isFloating($variantModel) && isset($section['order'])) {
                $orders[] = [(int) $section['order'], $key];
            }
        }

        // Aturan 3
        $hitung = array_count_values(array_column($orders, 0));

        foreach ($hitung as $angka => $berapa) {
            if ($berapa > 1) {
                $kembar = array_column(array_filter($orders, fn (array $o): bool => $o[0] === $angka), 1);

                $temuan[] = $this->masalah(
                    'order_duplicate',
                    'blocking',
                    "Urutan {$angka} dipakai lebih dari satu section: ".implode(', ', array_map(
                        fn (string $k): string => $this->catalog->label($k),
                        $kembar,
                    )).'.',
                );
            }
        }

        // Aturan 4
        if (! $adaCover) {
            $temuan[] = $this->masalah(
                'cover_missing',
                'blocking',
                'Tidak ada section Sampul yang menyala. Undangan tanpa sampul tidak punya pintu masuk.',
            );
        }

        return $temuan;
    }

    /**
     * Aturan 5–7, ditambah peringatan kontras yang tidak memblokir.
     *
     * @param  array<string, mixed>  $config
     * @return array<int, array{rule: string, level: string, message: string}>
     */
    private function checkColors(array $config): array
    {
        $temuan = [];
        $colors = is_array($config['tokens']['color'] ?? null) ? $config['tokens']['color'] : [];

        // Aturan 5
        foreach ($colors as $nama => $nilai) {
            if (! is_string($nilai) || ! $this->tokens->isHex($nilai)) {
                $temuan[] = $this->masalah(
                    'color_invalid',
                    'blocking',
                    "Warna \"{$nama}\" bukan hex enam digit yang sah.",
                );
            }
        }

        /*
         * Latar halaman yang sebenarnya dirender bukan token `bg`,
         * melainkan turunannya di stylesheet:
         *
         *   --uk-bg-page: color-mix(in srgb, var(--uk-color-bg) 90%, var(--uk-color-text))
         *
         * Dulu aturan "di atas latar halaman" diukur ke `bg`, jadi selalu
         * sedikit lebih optimistis daripada halaman sungguhan. Pada
         * sage-arch selisihnya menentukan: teks redup 5,21:1 terhadap `bg`
         * tapi hanya 4,32:1 di tempat ia benar-benar dipakai, dan audit
         * axe-core menangkapnya sementara validator ini meluluskannya.
         */
        $colors['bg_page'] = $this->contrast->mix($colors['bg'] ?? null, $colors['text'] ?? null, 90)
            ?? ($colors['bg'] ?? null);

        $pasangan = [
            // Aturan 6 & 7 — memblokir.
            ['text', 'bg_page', 'blocking', 'contrast_text_bg', 'Teks di atas latar halaman'],
            ['on_primary', 'primary', 'blocking', 'contrast_on_primary', 'Teks di dalam tombol'],
            /*
             * Tidak disebut dokumen 07 tapi sama-sama teks berukuran normal.
             * Dijadikan peringatan, bukan penghalang: menaikkannya jadi
             * aturan memblokir akan mengubah syarat publish tanpa diputuskan
             * siapa pun.
             */
            ['muted', 'bg_page', 'warning', 'contrast_muted_bg', 'Teks redup di atas latar halaman'],
            ['text', 'surface', 'warning', 'contrast_text_surface', 'Teks di atas kartu'],
            /*
             * Accent dipakai sebagai warna teks di belasan tempat
             * (kutipan, sumber ayat, tautan Instagram, tautan footer).
             * Tidak pernah diperiksa sebelumnya, dan di dua dari tiga tema
             * bawaan rasionya di bawah 2,5:1. Peringatan, bukan penghalang,
             * dengan alasan yang sama seperti `muted`.
             */
            ['accent', 'bg_page', 'warning', 'contrast_accent_bg', 'Teks aksen di atas latar halaman'],
        ];

        foreach ($pasangan as [$depan, $belakang, $level, $rule, $label]) {
            $rasio = $this->contrast->ratio($colors[$depan] ?? null, $colors[$belakang] ?? null);

            if ($rasio === null || $rasio >= Contrast::AA) {
                continue;
            }

            $temuan[] = $this->masalah(
                $rule,
                $level,
                "{$label} hanya ".number_format($rasio, 2, ',', '.').':1, di bawah ambang 4,5:1.',
            );
        }

        return $temuan;
    }

    /**
     * Aturan 8.
     *
     * @param  array<string, mixed>  $config
     * @return array<int, array{rule: string, level: string, message: string}>
     */
    private function checkFonts(array $config): array
    {
        $temuan = [];
        $fonts = is_array($config['tokens']['font'] ?? null) ? $config['tokens']['font'] : [];

        foreach ($fonts as $peran => $font) {
            if ($font === null) {
                continue;
            }

            $family = is_array($font) ? ($font['family'] ?? null) : $font;

            if (is_string($family) && $this->tokens->fontTersedia((string) $peran, $family)) {
                continue;
            }

            $temuan[] = $this->masalah(
                'font_unknown',
                'blocking',
                'Font "'.(is_string($family) ? $family : '?')."\" tidak disediakan platform untuk peran {$peran}.",
            );
        }

        return $temuan;
    }

    /** @return array{rule: string, level: string, message: string} */
    private function masalah(string $rule, string $level, string $message): array
    {
        return ['rule' => $rule, 'level' => $level, 'message' => $message];
    }
}
