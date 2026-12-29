<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ThemeStatus;
use App\Enums\ThemeTier;
use App\Enums\VersionStatus;
use App\Models\Theme;
use App\Models\ThemeVersion;
use Illuminate\Database\Seeder;

/**
 * Tiga tema Fase 1 (dokumen 07 §tiga tema). Sebelum theme builder jadi,
 * tema ditambahkan di sini sebagai konfigurasi JSON — tanpa menulis kode,
 * selama semua varian yang dipakai sudah terdaftar di SectionVariantSeeder.
 */
class ThemeSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->themes() as $definition) {
            $config = $definition['config'];
            unset($definition['config']);

            $theme = Theme::updateOrCreate(['slug' => $definition['slug']], $definition);

            ThemeVersion::updateOrCreate(
                ['theme_id' => $theme->id, 'version' => 1],
                [
                    'config' => $config,
                    'changelog' => 'Versi awal.',
                    'status' => VersionStatus::Published,
                    'published_at' => now(),
                ],
            );
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function themes(): array
    {
        return [
            [
                'name' => 'Sage Arch',
                'slug' => 'sage-arch',
                'category' => 'floral',
                'event_type_keys' => ['wedding', 'khitanan', 'aqiqah'],
                'tier' => ThemeTier::Basic,
                'status' => ThemeStatus::Published,
                'demo_slug' => 'sage-arch',
                'sort_order' => 1,
                'config' => $this->config(
                    colors: [
                        /*
                         * Sage dipertua dari #8A9A5B ke sage-700: putih di atas
                         * #8A9A5B hanya 3,06:1, gagal aturan 7 dokumen 07 —
                         * tema ini tidak akan bisa diterbitkan oleh validatornya
                         * sendiri. #5F6C3C memberi 5,68:1 tanpa mengubah warna
                         * teks tombol.
                         *
                         * Aksen dan muted menyusul belakangan. Emas #C9A227 hanya
                         * 1,89:1 di atas bg_page, dan bg_page bukan bg mentah
                         * melainkan campuran bg dengan teks 90% (#E6E3DE di sini,
                         * jauh lebih gelap) — salah ukur di situ membuat warna
                         * yang kelihatan aman ternyata gagal. #7B6318 adalah emas
                         * paling terang yang mencapai 4,5:1; lebih terang sedikit
                         * saja sudah jatuh. Yang paling kelihatan dampaknya:
                         * handle Instagram mempelai, sebelumnya nyaris tak
                         * terbaca di atas krem.
                         *
                         * Marginnya tipis, 4,51:1 dan 4,55:1, demi menjaga warna
                         * setua mungkin. ThemeContrastTest yang membuat margin
                         * setipis itu aman dipakai.
                         */
                        'primary' => '#5F6C3C', 'secondary' => '#BCC9AC', 'accent' => '#7B6318',
                        'bg' => '#FAF7F2', 'surface' => '#FFFFFF', 'text' => '#2E2A26',
                        'muted' => '#6B645D', 'on_primary' => '#FFFFFF', 'overlay' => '#1A1613',
                    ],
                    fonts: ['display' => 'Cormorant Garamond', 'body' => 'Inter', 'script' => 'Great Vibes'],
                    style: ['frame' => 'arch', 'ornament_set' => 'floral-sage', 'animation' => 'fade-up'],
                    sections: [
                        ['cover', 'cover-arch', ['overlay_opacity' => 0.35, 'overlay_gradient' => 'bottom']],
                        ['opening', 'opening-verse', ['preset' => 'qs_arrum_21']],
                        ['profile', 'profile-dual', ['photo_shape' => 'arch', 'separator' => 'ampersand']],
                        ['countdown', 'countdown-box', []],
                        ['events', 'events-card', []],
                        ['story', 'story-timeline', []],
                        ['gallery', 'gallery-grid', ['columns' => 2, 'aspect' => 'portrait']],
                        ['rsvp', 'rsvp-card', []],
                        ['wishes', 'wishes-list', []],
                        ['gift', 'gift-modal', []],
                        ['closing', 'closing-ornament', []],
                        ['footer', 'footer-credit', []],
                    ],
                    floating: [
                        ['bottomnav', 'bottomnav-icon', ['items' => ['cover', 'profile', 'events', 'rsvp', 'gallery']]],
                        ['music', 'music-floating', []],
                        ['particles', 'particles-petal', ['density' => 'low']],
                    ],
                ),
            ],
            [
                'name' => 'Ivory Minimal',
                'slug' => 'ivory-minimal',
                'category' => 'minimalis',
                'event_type_keys' => ['wedding', 'graduation', 'general'],
                'tier' => ThemeTier::Basic,
                'status' => ThemeStatus::Published,
                'demo_slug' => 'ivory-minimal',
                'sort_order' => 2,
                'config' => $this->config(
                    colors: [
                        'primary' => '#2E2A26', 'secondary' => '#B3A897', 'accent' => '#7B6318',
                        'bg' => '#FFFDF9', 'surface' => '#FFFFFF', 'text' => '#2E2A26',
                        'muted' => '#6B645D', 'on_primary' => '#FFFFFF', 'overlay' => '#000000',
                    ],
                    fonts: ['display' => 'Cormorant Garamond', 'body' => 'Inter', 'script' => null],
                    style: ['frame' => 'none', 'ornament_set' => 'none', 'animation' => 'fade'],
                    sections: [
                        ['cover', 'cover-fullbleed', ['overlay_opacity' => 0.45, 'overlay_gradient' => 'full']],
                        ['opening', 'opening-plain', []],
                        ['profile', 'profile-stacked', ['photo_shape' => 'circle']],
                        ['countdown', 'countdown-inline', []],
                        ['events', 'events-split', []],
                        ['gallery', 'gallery-masonry', ['columns' => 2, 'aspect' => 'auto']],
                        ['rsvp', 'rsvp-inline', []],
                        ['wishes', 'wishes-card', []],
                        ['gift', 'gift-accordion', []],
                        ['closing', 'closing-simple', []],
                        ['footer', 'footer-credit', []],
                    ],
                    floating: [
                        ['bottomnav', 'bottomnav-pill', ['items' => ['cover', 'profile', 'events', 'rsvp', 'gallery']]],
                        ['music', 'music-mini', []],
                    ],
                ),
            ],
            [
                'name' => 'Gold Luxe',
                'slug' => 'gold-luxe',
                'category' => 'luxury',
                'event_type_keys' => ['wedding'],
                'tier' => ThemeTier::Premium,
                'status' => ThemeStatus::Published,
                'demo_slug' => 'gold-luxe',
                'sort_order' => 3,
                'config' => $this->config(
                    colors: [
                        'primary' => '#C9A227', 'secondary' => '#9A7B18', 'accent' => '#E3CE93',
                        'bg' => '#1A1613', 'surface' => '#241F1A', 'text' => '#F2EDE4',
                        'muted' => '#B3A897', 'on_primary' => '#1A1613', 'overlay' => '#000000',
                    ],
                    fonts: ['display' => 'Playfair Display', 'body' => 'Inter', 'script' => 'Great Vibes'],
                    style: ['frame' => 'gold-border', 'ornament_set' => 'art-deco', 'animation' => 'fade-up'],
                    sections: [
                        ['cover', 'cover-split', ['overlay_opacity' => 0.5, 'overlay_gradient' => 'bottom']],
                        ['opening', 'opening-quote', []],
                        ['profile', 'profile-card', ['photo_shape' => 'square']],
                        ['countdown', 'countdown-circle', []],
                        ['events', 'events-timeline', []],
                        ['story', 'story-alternating', []],
                        ['gallery', 'gallery-slider', ['autoplay' => false]],
                        ['video', 'video-thumbnail', []],
                        ['rsvp', 'rsvp-card', []],
                        ['wishes', 'wishes-bubble', []],
                        ['gift', 'gift-modal', []],
                        ['closing', 'closing-photo', []],
                        ['footer', 'footer-credit', []],
                    ],
                    floating: [
                        ['bottomnav', 'bottomnav-icon', ['items' => ['cover', 'profile', 'events', 'rsvp', 'gallery']]],
                        ['music', 'music-floating', []],
                        ['particles', 'particles-sparkle', ['density' => 'low']],
                    ],
                ),
            ],
        ];
    }

    /**
     * @param  array<string, string>  $colors
     * @param  array<string, string|null>  $fonts
     * @param  array<string, string>  $style
     * @param  array<int, array{0: string, 1: string, 2: array<string, mixed>}>  $sections
     * @param  array<int, array{0: string, 1: string, 2: array<string, mixed>}>  $floating
     * @return array<string, mixed>
     */
    private function config(array $colors, array $fonts, array $style, array $sections, array $floating): array
    {
        $ordered = [];

        foreach ($sections as $index => [$key, $variant, $options]) {
            $ordered[] = [
                'key' => $key,
                'variant' => $variant,
                'order' => $index + 1,
                'enabled' => true,
                'options' => $options,
            ];
        }

        foreach ($floating as [$key, $variant, $options]) {
            $ordered[] = [
                'key' => $key,
                'variant' => $variant,
                'enabled' => true,
                'options' => $options,
            ];
        }

        return [
            'schema_version' => 1,
            'tokens' => [
                'color' => $colors,
                'font' => [
                    'display' => ['family' => $fonts['display'], 'weights' => [400, 600]],
                    'body' => ['family' => $fonts['body'], 'weights' => [400, 500]],
                    'script' => $fonts['script'] !== null
                        ? ['family' => $fonts['script'], 'weights' => [400]]
                        : null,
                ],
                'scale' => ['display' => 1.0, 'body' => 1.0],
                'radius' => 'lg',
                'frame' => $style['frame'],
                'ornament_set' => $style['ornament_set'],
                'animation' => $style['animation'],
            ],
            'sections' => $ordered,
            'assets' => [],
        ];
    }
}
