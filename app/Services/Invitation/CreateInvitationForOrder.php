<?php

declare(strict_types=1);

namespace App\Services\Invitation;

use App\Enums\ActorType;
use App\Enums\InvitationStatus;
use App\Enums\PersonRole;
use App\Models\EventType;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Jembatan dari pesanan ke undangan (dokumen 04 §7, dokumen 08).
 *
 * Sebelum ini tidak ada: satu-satunya pembuat Invitation adalah seeder
 * demo, sehingga pesanan sungguhan mentok di "Menunggu data" dan seluruh
 * alur di hilirnya — portal, editor, tamu, terbit — tidak pernah bisa
 * dijalani pelanggan nyata.
 *
 * Undangan lahir sebagai draf. Menerbitkan tetap keputusan terpisah yang
 * menyalakan masa aktif, dan itu bukan urusan pembuatan.
 */
class CreateInvitationForOrder
{
    /**
     * @param  array{event_type_id?: int|null, theme_id?: int|null, slug?: string|null, title?: string|null, party_a_nickname?: string|null, party_b_nickname?: string|null}  $data
     */
    public function handle(Order $order, array $data, User $actor): Invitation
    {
        if ($order->invitation_id !== null) {
            throw new RuntimeException('Pesanan ini sudah punya undangan.');
        }

        $eventType = $this->eventType($order, $data);
        $theme = $this->theme($order, $data);
        $version = $theme->publishedVersion;

        if ($version === null) {
            throw new RuntimeException(
                "Tema {$theme->name} belum punya versi terbit, jadi undangan tidak bisa dipakukan ke mana pun."
            );
        }

        /*
         * Tier tema dibatasi paket. Aturan ini sudah dipakai formulir
         * pemesanan; admin yang membuat undangan tidak boleh melewatinya,
         * karena pelanggan membayar untuk tingkat tertentu.
         */
        if (! $order->package->allowsTheme($theme)) {
            throw new RuntimeException(
                "Tema {$theme->name} di luar jangkauan paket {$order->package->name}."
            );
        }

        $nicknames = $this->nicknames($order, $data);

        return DB::transaction(function () use ($order, $data, $actor, $eventType, $version, $theme, $nicknames): Invitation {
            $invitation = Invitation::create([
                'client_id' => $order->client_id,
                'order_id' => $order->id,
                'event_type_id' => $eventType->id,
                'theme_version_id' => $version->id,
                'slug' => $this->slug($order, $data),
                'title' => $this->title($data, $eventType, $nicknames),
                'status' => InvitationStatus::Draft,
                'is_demo' => false,

                /*
                 * expires_at sengaja dibiarkan kosong: masa aktif mulai
                 * berjalan saat diterbitkan, bukan saat draf dibuat.
                 */
                'expires_at' => null,
                'theme_overrides' => [],
                'settings' => [
                    'locale' => 'id',
                    'guest_name_disclaimer' => 'Mohon maaf apabila terdapat kesalahan nama/gelar',
                    'rsvp_enabled' => true,
                    'wishes_enabled' => true,
                    'wishes_moderation' => false,
                ],
            ]);

            $this->createPersons($invitation, $eventType, $nicknames);

            // Dua arah: papan kanban membaca orders.invitation_id.
            $order->forceFill(['invitation_id' => $invitation->id])->save();

            $order->events()->create([
                'from_status' => $order->status,
                'to_status' => $order->status,
                'actor_type' => ActorType::Admin,
                'actor_id' => $actor->id,
                'note' => "Undangan dibuat: /{$invitation->slug} (tema {$theme->name})",
                'meta' => [
                    'invitation_id' => $invitation->id,
                    'theme_version_id' => $version->id,
                ],
            ]);

            return $invitation;
        });
    }

    /**
     * Nama panggilan dari pesanan dipakai apa adanya, kecuali admin
     * menimpanya: pelanggan sudah pernah menjawab ini di formulir.
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function nicknames(Order $order, array $data): array
    {
        return array_values(array_filter([
            trim((string) ($data['party_a_nickname'] ?? $order->party_a_nickname ?? '')),
            trim((string) ($data['party_b_nickname'] ?? $order->party_b_nickname ?? '')),
        ], fn (string $n): bool => $n !== ''));
    }

    /** @param array<string, mixed> $data */
    private function eventType(Order $order, array $data): EventType
    {
        $id = $data['event_type_id'] ?? $order->event_type_id;

        if (! is_numeric($id)) {
            throw new RuntimeException('Jenis acara belum ditentukan.');
        }

        return EventType::query()->findOrFail((int) $id);
    }

    /** @param array<string, mixed> $data */
    private function theme(Order $order, array $data): Theme
    {
        $id = $data['theme_id'] ?? $order->theme_id;

        if (! is_numeric($id)) {
            throw new RuntimeException('Tema belum dipilih.');
        }

        return Theme::query()->findOrFail((int) $id);
    }

    /** @param array<string, mixed> $data */
    private function slug(Order $order, array $data): string
    {
        $slug = mb_strtolower(trim((string) ($data['slug'] ?? $order->requested_slug ?? '')));

        if ($slug === '') {
            throw new RuntimeException('Alamat undangan belum ditentukan.');
        }

        return $slug;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $nicknames
     */
    private function title(array $data, EventType $eventType, array $nicknames): string
    {
        $judul = trim((string) ($data['title'] ?? ''));

        if ($judul !== '') {
            return $judul;
        }

        if (count($nicknames) >= 2) {
            return "{$eventType->name} {$nicknames[0]} & {$nicknames[1]}";
        }

        return $nicknames === []
            ? $eventType->name
            : "{$eventType->name} {$nicknames[0]}";
    }

    /**
     * Baris mempelai dibuat kosong selain nama panggilan: sisanya diisi
     * pelanggan lewat portal, dan itu memang tujuan portalnya.
     *
     * @param  list<string>  $nicknames
     */
    private function createPersons(Invitation $invitation, EventType $eventType, array $nicknames): void
    {
        $roles = $this->rolesFor($eventType, count($nicknames));

        foreach ($nicknames as $i => $nickname) {
            if (! isset($roles[$i])) {
                break;
            }

            $invitation->persons()->create([
                'role' => $roles[$i],
                'sort_order' => $i,
                'full_name' => $nickname,
                'nickname' => $nickname,
            ]);
        }
    }

    /**
     * Acara berpasangan memakai bride/groom; sisanya satu tokoh utama.
     *
     * @return list<PersonRole>
     */
    private function rolesFor(EventType $eventType, int $jumlah): array
    {
        if ($jumlah >= 2) {
            return [PersonRole::Bride, PersonRole::Groom];
        }

        return [match ($eventType->key) {
            'khitanan', 'aqiqah' => PersonRole::Child,
            'graduation' => PersonRole::Graduate,
            default => PersonRole::Celebrant,
        }];
    }
}
