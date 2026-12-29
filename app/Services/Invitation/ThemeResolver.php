<?php

declare(strict_types=1);

namespace App\Services\Invitation;

use App\Models\SectionVariant;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;

/**
 * Mengubah daftar section di konfigurasi tema menjadi daftar section yang
 * benar-benar bisa dirender, lengkap dengan varian dan opsi finalnya.
 */
class ThemeResolver
{
    public function __construct(
        private readonly SectionRegistry $registry,
        private readonly RequirementChecker $checker,
    ) {}

    /**
     * Urutan baku halaman undangan (dokumen 06 §7).
     *
     * Dipakai sebagai cadangan ketika konfigurasi tema tidak menyebut
     * `order`. Tanpa ini, section yang ditambahkan tanpa angka urut jatuh ke
     * 0 dan muncul mendahului sampul — bukan kesalahan yang terlihat saat
     * menulis konfigurasi, tapi sangat terlihat oleh tamu.
     *
     * @var array<int, string>
     */
    public const CANONICAL_ORDER = [
        'cover', 'opening', 'profile', 'countdown', 'events', 'story',
        'gallery', 'video', 'livestream', 'dresscode', 'protocol', 'rsvp',
        'wishes', 'gift', 'turut_mengundang', 'instagram_filter', 'closing',
        'footer',
    ];

    /**
     * Section yang hanya ada pada paket tertentu.
     *
     * Dikunci di sini, satu-satunya tempat yang dilewati semua render:
     * halaman tamu, pratinjau admin, dan pratinjau builder. Menguncinya
     * di editor saja berarti section tetap tayang untuk tamu begitu
     * temanya mengaktifkannya, dan tema dipakai bersama lintas paket.
     *
     * @var array<string, string>
     */
    private const FITUR_PAKET = [
        'video' => 'video',
        'music' => 'custom_music',
    ];

    /**
     * Mengisi $context->sections, $context->floating, dan $context->skipped.
     * Section yang tidak memenuhi syarat dilewati diam-diam, bukan error.
     */
    public function apply(RenderContext $context): void
    {
        $eventTypeKey = $context->invitation->eventType->key;
        $candidates = [];
        $ordered = [];
        $floating = [];
        $skipped = [];

        foreach ($context->config['sections'] ?? [] as $definition) {
            $key = (string) ($definition['key'] ?? '');
            $variantKey = (string) ($definition['variant'] ?? '');

            if ($key === '' || $variantKey === '') {
                continue;
            }

            if (($definition['enabled'] ?? true) === false) {
                continue;
            }

            $variant = $this->registry->find($key, $variantKey);

            if ($variant === null) {
                $skipped[] = new SkippedSection($key, $variantKey, 'variant_not_found');

                continue;
            }

            if (! $variant->is_active) {
                $skipped[] = new SkippedSection($key, $variantKey, 'variant_inactive');

                continue;
            }

            /*
             * Diperiksa sebelum syarat data: tidak ada gunanya menyuruh
             * admin mengunggah video untuk section yang memang tidak
             * dibeli pelanggan ini.
             */
            $fitur = self::FITUR_PAKET[$key] ?? null;

            if ($fitur !== null && ! $context->invitation->packageAllows($fitur)) {
                $skipped[] = new SkippedSection($key, $variantKey, 'package_locked');

                continue;
            }

            $supported = $this->registry->eventTypes($variant);

            if ($supported !== null && ! in_array($eventTypeKey, $supported, strict: true)) {
                $skipped[] = new SkippedSection($key, $variantKey, 'event_type_unsupported');

                continue;
            }

            $missing = $this->checker->missing($this->registry->requirements($variant), $context);

            if ($missing !== []) {
                /*
                 * Syarat `guest.*` tidak bisa dipenuhi konteks tanpa tamu,
                 * dan itu bukan kesalahan: pratinjau memang tidak punya
                 * tamu. Dibedakan supaya daftar peringatan admin tidak
                 * selamanya memuat section yang sehat.
                 */
                $reason = $context->guest === null
                    && array_all($missing, fn (string $path) => str_starts_with($path, 'guest.'))
                    ? 'needs_guest'
                    : 'missing_data';

                $skipped[] = new SkippedSection($key, $variantKey, $reason, $missing);

                continue;
            }

            /*
             * Varian terdaftar tapi partial Blade-nya belum ada — mis. varian
             * baru di registry yang file-nya belum dibuat. Ini kesalahan kami,
             * bukan kesalahan data pelanggan, jadi dicatat ke log; undangan
             * yang sudah tayang tetap tampil tanpa section itu, bukan 500.
             */
            if (! View::exists($variant->viewPath())) {
                Log::warning('Partial section tidak ditemukan', [
                    'section' => $key,
                    'variant' => $variantKey,
                    'view' => $variant->viewPath(),
                ]);

                $skipped[] = new SkippedSection($key, $variantKey, 'view_missing');

                continue;
            }

            $options = $this->kunciOpsi($key, $this->mergeOptions($variant, $definition), $context);

            if ($this->registry->isFloating($variant)) {
                $floating[] = new ResolvedSection(
                    key: $key,
                    variant: $variantKey,
                    order: 0,
                    options: $options,
                    view: $variant->viewPath(),
                    floating: true,
                );

                continue;
            }

            // Dikumpulkan dulu: angka urut sebuah section bergantung pada
            // section lain yang lolos, jadi belum bisa ditentukan di sini.
            $candidates[] = [
                'key' => $key,
                'definition' => $definition,
                'options' => $options,
                'view' => $variant->viewPath(),
                'variant' => $variantKey,
            ];
        }

        $candidates = $this->jaminKredit($candidates, $context);

        $orders = $this->resolveOrders($candidates);

        foreach ($candidates as $i => $candidate) {
            $ordered[] = [
                'order' => $orders[$i],
                'section' => new ResolvedSection(
                    key: $candidate['key'],
                    variant: $candidate['variant'],
                    order: (int) round($orders[$i] * 100),
                    options: $candidate['options'],
                    view: $candidate['view'],
                    floating: false,
                ),
            ];
        }

        // Urutan stabil: dua section dengan angka sama tetap mengikuti urutan
        // tulisnya di konfigurasi tema, bukan urutan acak dari usort.
        usort($ordered, fn (array $a, array $b) => $a['order'] <=> $b['order']);

        $context->sections = array_column($ordered, 'section');
        $context->floating = $floating;
        $context->skipped = $skipped;
    }

    /**
     * Angka urut tiap section, termasuk yang tidak menyebutnya.
     *
     * Tema lama menulis `order` di semua sectionnya. Ketika satu section
     * Fase 2 ditambahkan tanpa angka — kasus yang paling mungkin terjadi —
     * angka cadangan apa pun yang tetap akan menaruhnya di ujung halaman.
     * Jadi posisinya disisipkan di antara tetangganya menurut urutan baku
     * dokumen 06: setelah section baku terakhir yang ada sebelumnya, dan
     * sebelum yang pertama sesudahnya.
     *
     * @param  array<int, array{key: string, definition: array<string, mixed>}>  $entries
     * @return array<int, float> Angka urut, sesuai indeks $entries
     */
    private function resolveOrders(array $entries): array
    {
        $explicit = [];

        foreach ($entries as $i => $entry) {
            if (isset($entry['definition']['order'])) {
                $explicit[$i] = (float) $entry['definition']['order'];
            }
        }

        $orders = $explicit;

        foreach ($entries as $i => $entry) {
            if (isset($orders[$i])) {
                continue;
            }

            $canonical = array_search($entry['key'], self::CANONICAL_ORDER, strict: true);

            if ($canonical === false) {
                // Tidak dikenal urutan bakunya: taruh di akhir, tapi tetap
                // sebelum section yang tema sendiri taruh lebih belakang.
                $orders[$i] = $explicit === [] ? (float) $i : max($explicit) + 1 + $i;

                continue;
            }

            $before = null;
            $after = null;

            foreach ($entries as $j => $other) {
                if (! isset($explicit[$j])) {
                    continue;
                }

                $otherCanonical = array_search($other['key'], self::CANONICAL_ORDER, strict: true);

                if ($otherCanonical === false) {
                    continue;
                }

                if ($otherCanonical < $canonical) {
                    $before = $before === null ? $explicit[$j] : max($before, $explicit[$j]);
                } elseif ($otherCanonical > $canonical) {
                    $after = $after === null ? $explicit[$j] : min($after, $explicit[$j]);
                }
            }

            /*
             * Posisinya di dalam celah ditentukan indeks bakunya, bukan
             * titik tengah. Beberapa section bisa jatuh ke celah yang sama —
             * video, livestream, dan dresscode semuanya di antara galeri dan
             * RSVP — dan titik tengah akan memberi ketiganya angka identik,
             * sehingga urutannya kembali mengikuti urutan tulis.
             */
            $fraction = ($canonical + 1) / (count(self::CANONICAL_ORDER) + 1);

            $orders[$i] = match (true) {
                $before !== null && $after !== null => $before + ($after - $before) * $fraction,
                $before !== null => $before + $fraction,
                $after !== null => $after - 1 + $fraction,
                // Tidak ada satu pun angka eksplisit: urutan baku saja.
                default => (float) $canonical,
            };
        }

        return $orders;
    }

    /**
     * Opsi tema menimpa default registry; kunci yang tidak disebut tetap
     * memakai default.
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    /**
     * Kredit yang tidak bisa dihilangkan dengan membuang sectionnya.
     *
     * Mengunci opsi show_brand saja masih bisa dilewati: hapus section
     * footer dari tema, atau matikan saja centangnya, dan kreditnya
     * lenyap untuk setiap undangan yang memakai tema itu — termasuk
     * paket yang belum membeli penghapusannya. Tema dipakai bersama
     * lintas paket, jadi satu suntingan tema membagikan fitur berbayar
     * ke semua orang. Kalau paketnya tidak membuka remove_watermark dan
     * tidak ada footer yang lolos, satu dipasang di sini.
     *
     * @param  array<int, array{key: string, definition: array<string, mixed>, options: array<string, mixed>, view: string, variant: string}>  $candidates
     * @return array<int, array{key: string, definition: array<string, mixed>, options: array<string, mixed>, view: string, variant: string}>
     */
    private function jaminKredit(array $candidates, RenderContext $context): array
    {
        if ($context->invitation->packageAllows('remove_watermark')) {
            return $candidates;
        }

        foreach ($candidates as $candidate) {
            if ($candidate['key'] === 'footer') {
                return $candidates;
            }
        }

        $variant = $this->registry->find('footer', 'footer-credit');

        if ($variant === null || ! $variant->is_active || ! View::exists($variant->viewPath())) {
            return $candidates;
        }

        $candidates[] = [
            'key' => 'footer',
            // Tanpa 'order': urutan bakunya menaruh footer paling akhir,
            // yang memang tempatnya.
            'definition' => ['key' => 'footer', 'variant' => 'footer-credit'],
            'options' => array_replace($this->mergeOptions($variant, []), ['show_brand' => true]),
            'view' => $variant->viewPath(),
            'variant' => 'footer-credit',
        ];

        return $candidates;
    }

    /**
     * Opsi setelah yang dikunci paket dipaksa kembali.
     *
     * Kredit UndanganKu bukan section tersendiri melainkan satu opsi di
     * footer, jadi ia tidak bisa dilewati seperti video dan musik: yang
     * dimatikan tema dinyalakan lagi di sini. Tanpa ini paket Basic
     * kehilangan kreditnya hanya karena satu kotak centang di builder
     * tema — padahal menghapus kredit itulah yang dijual sebagai fitur
     * paket yang lebih mahal.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    private function kunciOpsi(string $key, array $options, RenderContext $context): array
    {
        if ($key === 'footer' && ! $context->invitation->packageAllows('remove_watermark')) {
            $options['show_brand'] = true;
        }

        return $options;
    }

    /**
     * Opsi tema menimpa default registry; kunci yang tidak disebut tetap
     * memakai default.
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    private function mergeOptions(SectionVariant $variant, array $definition): array
    {
        // Satu definisi saja: endpoint undangan membaca opsi yang sama
        // lewat SectionOptions, dan dua penggabungan akan pelan-pelan
        // tidak sepakat.
        return SectionOptions::merge($variant, $definition);
    }
}
