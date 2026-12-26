<?php

declare(strict_types=1);

namespace App\Services\Portal;

use App\Enums\IntakeStep;
use App\Enums\MediaCollection;
use App\Models\Invitation;
use Illuminate\Support\Facades\DB;

class IntakeWizard
{
    /**
     * Simpan satu langkah.
     *
     * Payload yang sudah tervalidasi selalu menggantikan isi langkah itu
     * seutuhnya, bukan digabung: wizard mengirim seluruh daftar tiap kali,
     * dan penggabungan parsial akan menghidupkan kembali baris yang baru
     * saja dihapus customer.
     *
     * @param  array<string, mixed>  $payload
     */
    public function save(Invitation $invitation, IntakeStep $step, array $payload): void
    {
        DB::transaction(function () use ($invitation, $step, $payload): void {
            match ($step) {
                IntakeStep::Persons => $this->savePersons($invitation, $payload),
                IntakeStep::Events => $this->saveEvents($invitation, $payload),
                IntakeStep::Story => $this->saveStories($invitation, $payload),
                IntakeStep::Gift => $this->saveGifts($invitation, $payload),
                IntakeStep::Music, IntakeStep::Settings => $this->saveSettings($invitation, $step, $payload),
                // Foto dan tamu punya endpointnya sendiri karena berkas dan
                // impor tidak muat di autosave.
                IntakeStep::Gallery, IntakeStep::Guests => null,
            };
        });
    }

    /**
     * Baca satu daftar baris dari payload.
     *
     * Payload datang dari validator sebagai array<string, mixed>, jadi
     * bentuk isinya dipastikan sekali di sini alih-alih dipercaya begitu
     * saja di tiap penyimpan.
     *
     * @param  array<string, mixed>  $payload
     * @return array<int, array<string, mixed>>
     */
    private function rows(array $payload, string $key): array
    {
        $rows = $payload[$key] ?? [];

        if (! is_array($rows)) {
            return [];
        }

        return array_values(array_filter($rows, is_array(...)));
    }

    /** @param array<string, mixed> $payload */
    private function savePersons(Invitation $invitation, array $payload): void
    {
        $kept = [];

        foreach ($this->rows($payload, 'persons') as $index => $person) {
            $row = $invitation->persons()->updateOrCreate(
                ['id' => $person['id'] ?? null],
                [
                    'role' => $person['role'] ?? 'bride',
                    'full_name' => $person['full_name'] ?? '',
                    'nickname' => $person['nickname'] ?? '',
                    'title_prefix' => $person['title_prefix'] ?? null,
                    'title_suffix' => $person['title_suffix'] ?? null,
                    'child_order' => $person['child_order'] ?? null,
                    'father_name' => $person['father_name'] ?? null,
                    'mother_name' => $person['mother_name'] ?? null,
                    'instagram' => $person['instagram'] ?? null,
                    'bio' => $person['bio'] ?? null,
                    'sort_order' => $index,
                ],
            );

            $kept[] = $row->id;
        }

        $invitation->persons()->whereNotIn('id', $kept ?: [0])->delete();
    }

    /** @param array<string, mixed> $payload */
    private function saveEvents(Invitation $invitation, array $payload): void
    {
        $kept = [];
        $events = $this->rows($payload, 'events');

        // Tepat satu acara utama: ada partial unique index yang akan menolak
        // dua-duanya, dan hitung mundur membaca yang pertama.
        $primary = collect($events)->search(fn (array $event) => ($event['is_primary'] ?? false) === true);
        $primary = $primary === false ? 0 : $primary;

        foreach ($events as $index => $event) {
            if (blank($event['starts_at'] ?? null)) {
                // Baris kosong yang masih diketik; jangan dibuat dulu karena
                // starts_at tidak boleh null di database.
                if (isset($event['id'])) {
                    $kept[] = (int) $event['id'];
                }

                continue;
            }

            $row = $invitation->events()->updateOrCreate(
                ['id' => $event['id'] ?? null],
                [
                    'key' => $event['key'] ?? 'acara',
                    'name' => $event['name'] ?? 'Acara',
                    'is_primary' => $index === $primary,
                    'starts_at' => $event['starts_at'],
                    'ends_at' => $event['ends_at'] ?? null,
                    'timezone' => $event['timezone'] ?? config('undanganku.timezone', 'Asia/Jakarta'),
                    'venue_name' => $event['venue_name'] ?? '',
                    'address' => $event['address'] ?? null,
                    'maps_url' => $event['maps_url'] ?? null,
                    'note' => $event['note'] ?? null,
                    'sort_order' => $index,
                ],
            );

            $kept[] = $row->id;
        }

        $invitation->events()->whereNotIn('id', $kept ?: [0])->delete();
    }

    /** @param array<string, mixed> $payload */
    private function saveStories(Invitation $invitation, array $payload): void
    {
        $kept = [];

        foreach ($this->rows($payload, 'stories') as $index => $story) {
            if (blank($story['title'] ?? null)) {
                continue;
            }

            $row = $invitation->stories()->updateOrCreate(
                ['id' => $story['id'] ?? null],
                [
                    'date_label' => $story['date_label'] ?? null,
                    'title' => $story['title'],
                    'body' => $story['body'] ?? null,
                    'sort_order' => $index,
                ],
            );

            $kept[] = $row->id;
        }

        $invitation->stories()->whereNotIn('id', $kept ?: [0])->delete();
    }

    /** @param array<string, mixed> $payload */
    private function saveGifts(Invitation $invitation, array $payload): void
    {
        $kept = [];

        foreach ($this->rows($payload, 'gifts') as $index => $gift) {
            if (blank($gift['type'] ?? null)) {
                continue;
            }

            $row = $invitation->gifts()->updateOrCreate(
                ['id' => $gift['id'] ?? null],
                [
                    'type' => $gift['type'],
                    'provider' => $gift['provider'] ?? null,
                    'account_number' => $gift['account_number'] ?? null,
                    'account_name' => $gift['account_name'] ?? null,
                    'address' => $gift['address'] ?? null,
                    'note' => $gift['note'] ?? null,
                    'sort_order' => $index,
                ],
            );

            $kept[] = $row->id;
        }

        $invitation->gifts()->whereNotIn('id', $kept ?: [0])->delete();
    }

    /** @param array<string, mixed> $payload */
    private function saveSettings(Invitation $invitation, IntakeStep $step, array $payload): void
    {
        $allowed = $step === IntakeStep::Music
            ? ['music_media_id', 'music_autoplay']
            : ['locale', 'rsvp_enabled', 'moderate_wishes', 'show_name_disclaimer', 'quote', 'quote_source'];

        $invitation->forceFill([
            'settings' => [
                ...($invitation->settings ?? []),
                ...array_intersect_key($payload, array_flip($allowed)),
            ],
        ])->save();
    }

    /**
     * Berapa langkah yang sudah dianggap selesai.
     *
     * Langkah opsional dihitung selesai begitu dibuka-tutup tanpa isi, karena
     * "tidak ingin menampilkan cerita cinta" adalah jawaban yang sah.
     *
     * @return array<string, bool>
     */
    public function completeness(Invitation $invitation): array
    {
        $invitation->loadMissing(['persons', 'events', 'media', 'stories', 'gifts', 'guests']);

        return [
            IntakeStep::Persons->value => $invitation->persons->count() === 2
                && $invitation->persons->every(fn ($p) => filled($p->full_name) && filled($p->nickname)),
            IntakeStep::Events->value => $invitation->events->isNotEmpty()
                && $invitation->events->every(fn ($e) => filled($e->venue_name)),
            IntakeStep::Gallery->value => $invitation->media->contains('collection', MediaCollection::Cover),
            IntakeStep::Story->value => true,
            IntakeStep::Gift->value => true,
            IntakeStep::Music->value => true,
            IntakeStep::Guests->value => true,
            IntakeStep::Settings->value => true,
        ];
    }

    /** @return array<int, string> Alasan kenapa belum bisa dikirim */
    public function blockers(Invitation $invitation): array
    {
        $done = $this->completeness($invitation);

        return collect(IntakeStep::ordered())
            ->reject(fn (IntakeStep $step) => $step->isOptional() || $done[$step->value])
            ->map(fn (IntakeStep $step) => match ($step) {
                IntakeStep::Persons => 'Lengkapi nama lengkap dan nama panggilan kedua mempelai.',
                IntakeStep::Events => 'Isi minimal satu acara beserta nama tempatnya.',
                IntakeStep::Gallery => 'Unggah minimal satu foto sampul.',
                default => $step->label().' belum lengkap.',
            })
            ->values()
            ->all();
    }
}
