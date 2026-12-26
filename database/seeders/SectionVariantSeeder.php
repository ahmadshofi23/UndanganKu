<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\SectionVariant;
use Illuminate\Database\Seeder;

/**
 * Katalog resmi section & varian yang dikenal rendering engine (dokumen 06).
 * Diisi lewat seeder, bukan input admin: menambah varian selalu berarti
 * menambah satu partial Blade, jadi datanya ikut kode.
 */
class SectionVariantSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->variants() as $variant) {
            SectionVariant::updateOrCreate(
                [
                    'section_key' => $variant['section_key'],
                    'variant_key' => $variant['variant_key'],
                ],
                $variant,
            );
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function variants(): array
    {
        $rows = [];

        foreach ($this->definitions() as $section) {
            foreach ($section['variants'] as $variantKey => $variantName) {
                $rows[] = [
                    'section_key' => $section['key'],
                    'variant_key' => $variantKey,
                    'name' => $variantName,
                    'preview_image' => null,
                    'supports' => [
                        'requires' => $section['requires'],
                        'optional' => $section['optional'],
                        'options' => $section['options'],
                        'event_types' => $section['event_types'] ?? null,
                        'floating' => $section['floating'] ?? false,
                    ],
                    'default_options' => $section['defaults'],
                    'min_photos' => $section['min_photos'] ?? 0,
                    'phase' => $section['phase'],
                    /*
                     * Fase 1 dan 2 sudah punya partial Blade-nya; fase 4 belum.
                     * Varian tanpa partial akan melempar saat dirender, jadi
                     * daftar ini harus mengikuti apa yang benar-benar ada.
                     */
                    'is_active' => in_array($section['phase'], [1, 2], strict: true),
                ];
            }
        }

        return $rows;
    }

    /** @return array<int, array<string, mixed>> */
    private function definitions(): array
    {
        return [
            // ------------------------------------------------------- Fase 1
            [
                'key' => 'cover',
                'phase' => 1,
                'min_photos' => 1,
                'variants' => [
                    'cover-classic' => 'Cover Classic',
                    'cover-split' => 'Cover Split',
                    'cover-fullbleed' => 'Cover Fullbleed',
                    'cover-arch' => 'Cover Arch',
                ],
                'requires' => ['persons.nickname', 'events.primary.starts_at', 'media.cover'],
                'optional' => ['guest.name', 'settings.guest_name_disclaimer'],
                'options' => ['overlay_opacity', 'overlay_gradient', 'text_align', 'show_scroll_hint', 'button_label', 'salutation_label', 'date_format'],
                'defaults' => [
                    'overlay_opacity' => 0.35,
                    'overlay_gradient' => 'bottom',
                    'text_align' => 'center',
                    'show_scroll_hint' => true,
                    'button_label' => 'Buka Undangan',
                    'salutation_label' => 'Kepada Yth.',
                    'date_format' => 'long',
                ],
            ],
            [
                'key' => 'opening',
                'phase' => 1,
                'variants' => [
                    'opening-quote' => 'Kutipan',
                    'opening-verse' => 'Ayat',
                    'opening-plain' => 'Teks Polos',
                ],
                'requires' => [],
                'optional' => ['settings.opening_text', 'settings.opening_source'],
                'options' => ['preset', 'show_source', 'italic'],
                'defaults' => ['preset' => 'custom', 'show_source' => true, 'italic' => false],
            ],
            [
                'key' => 'profile',
                'phase' => 1,
                'variants' => [
                    'profile-dual' => 'Dua Mempelai',
                    'profile-single' => 'Tokoh Tunggal',
                    'profile-stacked' => 'Bertumpuk',
                    'profile-card' => 'Kartu',
                ],
                'requires' => ['persons.full_name'],
                'optional' => ['persons.photo', 'persons.instagram', 'persons.child_order', 'persons.father_name', 'persons.mother_name', 'persons.title_suffix'],
                'options' => ['photo_shape', 'show_parents', 'show_instagram', 'order', 'separator'],
                'defaults' => [
                    'photo_shape' => 'arch',
                    'show_parents' => true,
                    'show_instagram' => true,
                    'order' => 'bride_first',
                    'separator' => 'ampersand',
                ],
            ],
            [
                'key' => 'countdown',
                'phase' => 1,
                'variants' => [
                    'countdown-box' => 'Kotak',
                    'countdown-inline' => 'Sebaris',
                    'countdown-circle' => 'Lingkaran',
                ],
                'requires' => ['events.primary.starts_at'],
                'optional' => [],
                'options' => ['show_calendar_button', 'labels', 'ongoing_text', 'finished_text'],
                'defaults' => [
                    'show_calendar_button' => true,
                    'labels' => 'id',
                    'ongoing_text' => 'Acara sedang berlangsung',
                    'finished_text' => 'Terima kasih atas doa dan restunya',
                ],
            ],
            [
                'key' => 'events',
                'phase' => 1,
                'variants' => [
                    'events-card' => 'Kartu',
                    'events-timeline' => 'Linimasa',
                    'events-split' => 'Terbagi',
                ],
                'requires' => ['events.starts_at', 'events.venue_name'],
                'optional' => ['events.ends_at', 'events.address', 'events.maps_url', 'events.static_map_path', 'events.note'],
                'options' => ['show_map', 'map_style', 'show_add_to_cal', 'time_format'],
                'defaults' => [
                    'show_map' => true,
                    'map_style' => 'static_image',
                    'show_add_to_cal' => true,
                    'time_format' => '24h',
                ],
            ],
            [
                'key' => 'gallery',
                'phase' => 1,
                'min_photos' => 1,
                'variants' => [
                    'gallery-grid' => 'Grid',
                    'gallery-slider' => 'Slider',
                    'gallery-masonry' => 'Masonry',
                    'gallery-filmstrip' => 'Filmstrip',
                ],
                'requires' => ['media.gallery'],
                'optional' => ['media.gallery.caption'],
                'options' => ['columns', 'aspect', 'lightbox', 'autoplay', 'max_visible'],
                'defaults' => [
                    'columns' => 2,
                    'aspect' => 'portrait',
                    'lightbox' => true,
                    'autoplay' => false,
                    'max_visible' => 9,
                ],
            ],
            [
                'key' => 'rsvp',
                'phase' => 1,
                'variants' => [
                    'rsvp-card' => 'Kartu',
                    'rsvp-inline' => 'Sebaris',
                ],
                'requires' => [],
                'optional' => ['guest.name', 'guest.quota'],
                'options' => ['show_headcount', 'show_message', 'allow_ragu', 'success_text', 'closed_text'],
                'defaults' => [
                    'show_headcount' => true,
                    'show_message' => true,
                    'allow_ragu' => true,
                    'success_text' => 'Terima kasih atas konfirmasi dan doanya',
                    'closed_text' => 'Konfirmasi kehadiran sudah ditutup',
                ],
            ],
            [
                'key' => 'wishes',
                'phase' => 1,
                'variants' => [
                    'wishes-list' => 'Daftar',
                    'wishes-bubble' => 'Gelembung',
                    'wishes-card' => 'Kartu',
                ],
                'requires' => [],
                'optional' => [],
                'options' => ['per_page', 'show_attendance', 'show_count', 'max_height'],
                'defaults' => [
                    'per_page' => 10,
                    'show_attendance' => true,
                    'show_count' => true,
                    'max_height' => 480,
                ],
            ],
            [
                'key' => 'gift',
                'phase' => 1,
                'variants' => [
                    'gift-modal' => 'Modal',
                    'gift-accordion' => 'Akordeon',
                ],
                'requires' => ['gifts'],
                'optional' => ['gifts.qr', 'gifts.address', 'gifts.note'],
                'options' => ['trigger_label', 'intro_text', 'show_address'],
                'defaults' => [
                    'trigger_label' => 'Kirim Hadiah',
                    'intro_text' => 'Doa restu Anda adalah hadiah terindah. Namun bila ingin memberi tanda kasih, dapat melalui:',
                    'show_address' => true,
                ],
            ],
            [
                'key' => 'closing',
                'phase' => 1,
                'variants' => [
                    'closing-simple' => 'Sederhana',
                    'closing-photo' => 'Dengan Foto',
                    'closing-ornament' => 'Berornamen',
                ],
                'requires' => ['persons.nickname'],
                'optional' => ['media.closing'],
                'options' => ['text'],
                'defaults' => ['text' => 'Merupakan suatu kebahagiaan dan kehormatan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.'],
            ],
            [
                'key' => 'bottomnav',
                'phase' => 1,
                'floating' => true,
                'variants' => [
                    'bottomnav-icon' => 'Ikon',
                    'bottomnav-pill' => 'Pil',
                ],
                'requires' => [],
                'optional' => [],
                'options' => ['items', 'show_labels', 'position'],
                'defaults' => [
                    'items' => ['cover', 'profile', 'events', 'rsvp', 'gallery'],
                    'show_labels' => true,
                    'position' => 'bottom',
                ],
            ],
            [
                'key' => 'music',
                'phase' => 1,
                'floating' => true,
                'variants' => [
                    'music-floating' => 'Melayang',
                    'music-mini' => 'Mini',
                ],
                'requires' => ['settings.music.media_id'],
                'optional' => [],
                'options' => ['position', 'show_title', 'loop'],
                'defaults' => ['position' => 'bottom-right', 'show_title' => false, 'loop' => true],
            ],
            [
                'key' => 'footer',
                'phase' => 1,
                'variants' => ['footer-credit' => 'Kredit'],
                'requires' => [],
                'optional' => [],
                'options' => ['show_brand'],
                'defaults' => ['show_brand' => true],
            ],

            // ------------------------------------------------------- Fase 2
            [
                'key' => 'story',
                'phase' => 2,
                'event_types' => ['wedding', 'graduation', 'birthday'],
                'variants' => [
                    'story-timeline' => 'Linimasa',
                    'story-alternating' => 'Berselang',
                    'story-card' => 'Kartu',
                ],
                'requires' => ['stories'],
                'optional' => ['stories.image'],
                'options' => ['show_dates', 'line_style'],
                'defaults' => ['show_dates' => true, 'line_style' => 'dashed'],
            ],
            [
                'key' => 'dresscode',
                'phase' => 2,
                'event_types' => ['wedding', 'birthday'],
                'variants' => [
                    'dresscode-swatch' => 'Palet Warna',
                    'dresscode-text' => 'Teks',
                ],
                'requires' => ['settings.dresscode'],
                'optional' => [],
                'options' => ['show_swatches'],
                'defaults' => ['show_swatches' => true],
            ],
            [
                'key' => 'turut_mengundang',
                'phase' => 2,
                'event_types' => ['wedding', 'khitanan', 'aqiqah'],
                'variants' => [
                    'turut-list' => 'Daftar',
                    'turut-columns' => 'Dua Kolom',
                ],
                'requires' => ['settings.turut_mengundang'],
                'optional' => [],
                'options' => ['title', 'columns'],
                'defaults' => ['title' => 'Turut Mengundang', 'columns' => 1],
            ],
            [
                'key' => 'livestream',
                'phase' => 2,
                'variants' => [
                    'livestream-button' => 'Tombol',
                    'livestream-card' => 'Kartu',
                ],
                'requires' => ['settings.livestream.url'],
                'optional' => ['settings.livestream.starts_at'],
                'options' => ['platform_label', 'show_schedule'],
                'defaults' => ['platform_label' => true, 'show_schedule' => true],
            ],
            [
                'key' => 'video',
                'phase' => 2,
                'variants' => [
                    'video-embed' => 'Tersemat',
                    'video-thumbnail' => 'Sampul (Facade)',
                ],
                'requires' => ['settings.video_url'],
                'optional' => [],
                'options' => ['provider', 'autoplay'],
                'defaults' => ['provider' => 'youtube', 'autoplay' => false],
            ],
            [
                'key' => 'instagram_filter',
                'phase' => 2,
                'variants' => ['igfilter-button' => 'Tombol'],
                'requires' => ['settings.instagram_filter_url'],
                'optional' => [],
                'options' => ['label'],
                'defaults' => ['label' => 'Coba Filter Kami'],
            ],
            [
                'key' => 'protocol',
                'phase' => 2,
                'variants' => [
                    'protocol-list' => 'Daftar',
                    'protocol-icons' => 'Dengan Ikon',
                ],
                'requires' => ['settings.protocol'],
                'optional' => [],
                'options' => [],
                'defaults' => [],
            ],
            [
                'key' => 'particles',
                'phase' => 2,
                'floating' => true,
                'variants' => [
                    'particles-petal' => 'Kelopak',
                    'particles-leaf' => 'Daun',
                    'particles-snow' => 'Salju',
                    'particles-sparkle' => 'Kilau',
                ],
                'requires' => [],
                'optional' => [],
                'options' => ['density', 'color'],
                'defaults' => ['density' => 'low', 'color' => 'accent'],
            ],

            // ------------------------------------------------------- Fase 4
            [
                'key' => 'qr_guest',
                'phase' => 4,
                'variants' => ['qr-card' => 'Kartu QR'],
                'requires' => ['guest.is_registered', 'package.features.qr_checkin'],
                'optional' => [],
                'options' => ['show_instruction'],
                'defaults' => ['show_instruction' => true],
            ],
            [
                'key' => 'seating',
                'phase' => 4,
                'variants' => ['seating-badge' => 'Badge Nomor Meja'],
                'requires' => ['guest.table_number'],
                'optional' => [],
                'options' => ['label'],
                'defaults' => ['label' => 'Nomor Meja'],
            ],
        ];
    }
}
