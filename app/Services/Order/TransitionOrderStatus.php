<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Enums\ActorType;
use App\Enums\InvitationStatus;
use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Satu-satunya jalan mengubah status pesanan.
 *
 * Transisi yang sah didefinisikan di OrderStatus; di sini yang dijaga adalah
 * efek sampingnya: jejak audit selalu tertulis, dan status undangan ikut
 * bergerak supaya papan kanban tidak pernah berbohong soal apa yang
 * sebenarnya dilihat tamu.
 */
class TransitionOrderStatus
{
    /**
     * @param  User|null  $actor  Null berarti customer sendiri yang memicunya
     *                            lewat portal; jejaknya dicatat sebagai Client,
     *                            bukan sebagai admin yang tidak melakukan apa-apa.
     */
    /** @param  array<string, mixed>|null  $meta  Payload terstruktur, mis. daftar catatan revisi. */
    public function handle(Order $order, OrderStatus $target, ?User $actor = null, ?string $note = null, ?array $meta = null): Order
    {
        $from = $order->status;

        if ($from === $target) {
            return $order;
        }

        if (! $from->canTransitionTo($target)) {
            $allowed = collect($from->allowedTransitions())
                ->map(fn (OrderStatus $status) => $status->label())
                ->implode(', ');

            throw new RuntimeException(
                $allowed === ''
                    ? "Status {$from->label()} sudah final dan tidak bisa dipindah."
                    : "Status tidak bisa dipindah ke sana. Dari {$from->label()} hanya bisa ke: {$allowed}.",
            );
        }

        return DB::transaction(function () use ($order, $from, $target, $actor, $note, $meta): Order {
            $order->forceFill(['status' => $target])->save();

            $record = $order->events()->create([
                'from_status' => $from,
                'to_status' => $target,
                'actor_type' => $actor === null ? ActorType::Client : ActorType::Admin,
                'actor_id' => $actor?->id,
                'note' => $note,
                'meta' => $meta,
            ]);

            $this->syncInvitation($order, $target);

            $order->refresh();

            OrderStatusChanged::dispatch($order, $from, $target, $record);

            return $order;
        });
    }

    /**
     * Status undangan mengikuti pesanan, tapi hanya untuk tahap yang
     * keduanya punya. `inquiry` dan `paid` belum punya undangan sama sekali.
     */
    private function syncInvitation(Order $order, OrderStatus $target): void
    {
        $invitation = $order->invitation;

        if ($invitation === null) {
            return;
        }

        $mapped = match ($target) {
            OrderStatus::InProgress => InvitationStatus::InProgress,
            OrderStatus::InReview => InvitationStatus::InReview,
            OrderStatus::Approved => InvitationStatus::Approved,
            OrderStatus::Published => InvitationStatus::Published,
            OrderStatus::Expired => InvitationStatus::Expired,
            OrderStatus::Archived => InvitationStatus::Archived,
            default => null,
        };

        if ($mapped === null) {
            return;
        }

        $attributes = ['status' => $mapped];

        if ($mapped === InvitationStatus::Published && $invitation->published_at === null) {
            $attributes['published_at'] = now();

            // Masa aktif dihitung sejak terbit, bukan sejak pesanan masuk:
            // pelanggan membayar untuk undangan yang hidup, bukan untuk
            // waktu yang habis saat kami mengerjakannya.
            $attributes['expires_at'] = now()->addDays(
                $order->package->duration_days ?? (int) config('undanganku.default_duration_days'),
            );
        }

        $invitation->forceFill($attributes)->save();
    }
}
