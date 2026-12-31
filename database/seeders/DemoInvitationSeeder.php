<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Attendance;
use App\Enums\GiftType;
use App\Enums\InvitationStatus;
use App\Enums\MediaCollection;
use App\Enums\MediaType;
use App\Enums\PersonRole;
use App\Models\EventType;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\Rsvp;
use App\Models\Theme;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Satu undangan demo per tema, dibangun dari EventType::sample_data.
 * Dipakai halaman demo katalog dan juga sebagai basis test browser — kalau
 * demo rusak, test ikut merah (dokumen 14 §11).
 */
class DemoInvitationSeeder extends Seeder
{
    /**
     * Satu berkas audio dipakai bersama ketiga demo. Berkas ini tidak ikut
     * di repo — audio tidak bisa dibangkitkan seperti gambar placeholder
     * (lihat GenerateDemoMediaCommand), dan menitipkan musik berlisensi di
     * git bukan urusan seeder. Taruh sendiri berkasnya di disk publik.
     */
    private const MUSIC_PATH = 'demo/music.mp3';

    /** Disk yang sama dengan baris media demo lain di seeder ini. */
    private const MUSIC_DISK = 'public';

    public function run(): void
    {
        if (! Storage::disk(self::MUSIC_DISK)->exists(self::MUSIC_PATH)) {
            /*
             * Sengaja hanya peringatan: demo tetap sah tanpa musik, dan
             * section musik dilewati diam-diam oleh ThemeResolver karena
             * `requires` -> settings.music.media_id tidak terpenuhi.
             */
            $this->command?->warn(sprintf(
                'Musik demo dilewati: %s belum ada di disk "%s". '
                .'Taruh satu berkas MP3 di sana lalu jalankan seeder ini lagi.',
                self::MUSIC_PATH,
                self::MUSIC_DISK,
            ));
        }

        $themes = Theme::with('publishedVersion')->get();

        foreach ($themes as $theme) {
            $version = $theme->publishedVersion;

            if ($version === null) {
                continue;
            }

            $eventTypeKey = $theme->event_type_keys[0] ?? 'wedding';
            $eventType = EventType::where('key', $eventTypeKey)->first();

            if ($eventType === null) {
                continue;
            }

            $this->buildDemo($theme->demo_slug ?? $theme->slug, $eventType, $version->id);
        }
    }

    private function buildDemo(string $slug, EventType $eventType, int $themeVersionId): void
    {
        $sample = $eventType->sample_data;
        /** @var array<int, array<string, mixed>> $persons */
        $persons = is_array($sample['persons'] ?? null) ? $sample['persons'] : [];
        /** @var array<int, array<string, mixed>> $events */
        $events = is_array($sample['events'] ?? null) ? $sample['events'] : [];

        $nicknames = collect($persons)->pluck('nickname')->filter()->values();
        $title = $nicknames->count() >= 2
            ? "The Wedding of {$nicknames[0]} & {$nicknames[1]}"
            : ($eventType->name.' '.($nicknames[0] ?? 'Demo'));

        $invitation = Invitation::updateOrCreate(
            ['slug' => $slug],
            [
                'event_type_id' => $eventType->id,
                'theme_version_id' => $themeVersionId,
                'title' => $title,
                'status' => InvitationStatus::Published,
                'is_demo' => true,
                'published_at' => now(),
                'expires_at' => null,          // demo tidak pernah kedaluwarsa
                'theme_overrides' => [],
                'settings' => [
                    'locale' => 'id',
                    'guest_name_disclaimer' => 'Mohon maaf apabila terdapat kesalahan nama/gelar',
                    'rsvp_enabled' => true,
                    'wishes_enabled' => true,
                    'wishes_moderation' => false,
                    'turut_mengundang' => ['Keluarga Besar Bapak Hadi Santoso', 'Keluarga Besar Bapak Agus Setiawan'],
                    'dresscode' => ['note' => 'Nuansa hijau sage dan krem', 'colors' => ['#8A9A5B', '#FAF7F2', '#C9A227']],
                ],
            ],
        );

        // Bersihkan isi lama agar seeder bisa dijalankan berulang
        $invitation->persons()->delete();
        $invitation->events()->delete();
        $invitation->gifts()->delete();
        $invitation->stories()->delete();
        $invitation->media()->delete();
        $invitation->guests()->delete();
        $invitation->rsvps()->delete();

        // Foto sampul (berkas contoh; varian dibuat job saat produksi)
        $cover = $invitation->media()->create([
            'type' => MediaType::Image,
            'collection' => MediaCollection::Cover,
            'disk' => 'public',
            'path' => "demo/{$slug}/cover.jpg",
            'variants' => [],
            'width' => 1200,
            'height' => 1800,
            'bytes' => 160_000,
            'sort_order' => 0,
            'processed_at' => null,
        ]);

        for ($i = 1; $i <= 6; $i++) {
            $invitation->media()->create([
                'type' => MediaType::Image,
                'collection' => MediaCollection::Gallery,
                'disk' => 'public',
                'path' => "demo/{$slug}/gallery-{$i}.jpg",
                'variants' => [],
                'width' => 1200,
                'height' => 1500,
                'bytes' => 140_000,
                'sort_order' => $i,
                'processed_at' => null,
            ]);
        }

        $this->seedMusic($invitation);

        foreach ($persons as $index => $person) {
            $invitation->persons()->create([
                'role' => PersonRole::from($person['role']),
                'sort_order' => $index + 1,
                'full_name' => $person['full_name'],
                'nickname' => $person['nickname'],
                'title_suffix' => $person['title_suffix'] ?? null,
                'child_order' => $person['child_order'] ?? null,
                'father_name' => $person['father_name'] ?? null,
                'mother_name' => $person['mother_name'] ?? null,
                'instagram' => $person['instagram'] ?? null,
                'photo_media_id' => null,
                'bio' => $person['bio'] ?? null,
            ]);
        }

        $baseDate = Carbon::now()->addMonths(4)->startOfDay();

        foreach ($events as $index => $event) {
            $time = $event['time'] ?? '09:00';
            [$hour, $minute] = array_map('intval', explode(':', $time));

            // Dibangun langsung di zona acara; model yang mengubahnya ke UTC
            $starts = Carbon::create(
                $baseDate->year, $baseDate->month, $baseDate->day,
                $hour, $minute, 0, 'Asia/Jakarta',
            );

            $invitation->events()->create([
                'key' => $event['key'],
                'name' => $event['name'],
                'sort_order' => $index + 1,
                'is_primary' => (bool) ($event['is_primary'] ?? false),
                'starts_at' => $starts,
                'ends_at' => $starts->copy()->addHours(3),
                'timezone' => 'Asia/Jakarta',
                'venue_name' => $event['venue_name'],
                'address' => $event['address'] ?? null,
                'maps_url' => 'https://maps.google.com/?q=-6.9175,107.6191',
                'lat' => -6.9175,
                'lng' => 107.6191,
            ]);
        }

        $invitation->gifts()->createMany([
            [
                'type' => GiftType::Bank,
                'provider' => 'BCA',
                'account_number' => '1234567890',
                'account_name' => 'Ayu Lestari',
                'sort_order' => 1,
            ],
            [
                'type' => GiftType::Address,
                'account_name' => 'Ayu Lestari',
                'address' => 'Jl. Merdeka No. 12, Bandung 40111',
                'note' => 'Mohon konfirmasi sebelum mengirim',
                'sort_order' => 2,
            ],
        ]);

        $invitation->stories()->createMany([
            ['date_label' => 'Maret 2021', 'title' => 'Pertemuan Pertama', 'body' => 'Dipertemukan dalam satu kepanitiaan kampus.', 'sort_order' => 1],
            ['date_label' => 'Agustus 2023', 'title' => 'Awal Hubungan', 'body' => 'Memutuskan untuk saling mengenal lebih jauh.', 'sort_order' => 2],
            ['date_label' => 'Desember 2026', 'title' => 'Lamaran', 'body' => 'Melamar dengan restu kedua keluarga.', 'sort_order' => 3],
        ]);

        // Beberapa tamu & ucapan supaya demo terasa hidup
        $category = $invitation->guestCategories()->create([
            'name' => 'Keluarga',
            'color' => '#8A9A5B',
            'sort_order' => 1,
        ]);

        $demoGuests = ['Bapak Budi Santoso', 'Ibu Siti Aminah', 'Rahmat Hidayat'];

        foreach ($demoGuests as $name) {
            $guest = $invitation->guests()->create([
                'category_id' => $category->id,
                'name' => $name,
                'token' => Guest::generateToken(),
                'quota' => 2,
            ]);

            Rsvp::create([
                'invitation_id' => $invitation->id,
                'guest_id' => $guest->id,
                'name' => $name,
                'attendance' => Attendance::Hadir,
                'headcount' => 2,
                'message' => 'Selamat menempuh hidup baru, semoga menjadi keluarga sakinah mawaddah warahmah.',
                'is_approved' => true,
            ]);
        }

        $invitation->forceFill([
            'wishes_count' => $invitation->rsvps()->withMessage()->count(),
        ])->saveQuietly();

        unset($cover);
    }

    /**
     * Baris media musik + penunjuknya di settings. Keduanya wajib: blade
     * membaca berkasnya lewat $ctx->music, sedangkan ThemeResolver menilai
     * kelayakan section dari settings.music.media_id (SectionVariantSeeder).
     * Mengisi salah satu saja membuat section muncul tanpa suara, atau
     * berkas ada tapi section tetap tersembunyi.
     */
    private function seedMusic(Invitation $invitation): void
    {
        $disk = Storage::disk(self::MUSIC_DISK);

        // Tanpa berkas, baris media hanya akan menghasilkan <audio> yang
        // gagal dimuat — lebih baik section tetap tersembunyi.
        if (! $disk->exists(self::MUSIC_PATH)) {
            return;
        }

        $music = $invitation->media()->create([
            'type' => MediaType::Audio,
            'collection' => MediaCollection::Music,
            'disk' => self::MUSIC_DISK,
            'path' => self::MUSIC_PATH,
            'variants' => [],
            'width' => null,
            'height' => null,
            'bytes' => $disk->size(self::MUSIC_PATH),
            'sort_order' => 0,
            'processed_at' => null,
        ]);

        /*
         * Media demo dihapus dan dibuat ulang tiap kali seeder jalan, jadi
         * id-nya berubah. Penunjuk di settings harus ditulis ulang setiap
         * kali, bukan hanya saat belum ada.
         */
        $settings = $invitation->settings ?? [];
        $settings['music'] = ['media_id' => $music->id];

        $invitation->forceFill(['settings' => $settings])->saveQuietly();
    }
}
