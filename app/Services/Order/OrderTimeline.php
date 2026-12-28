<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Enums\ActorType;
use App\Models\Order;

/**
 * Linimasa pesanan untuk halaman cek pesanan.
 *
 * Yang dikembalikan di sini sudah disaring untuk mata customer. Tabel
 * `order_events` adalah jejak audit internal: kolom `note` berisi tulisan
 * admin yang tidak ditujukan ke siapa pun di luar tim ("susah dihubungi",
 * alasan pembatalan apa adanya), `meta` berisi payload revisi, dan
 * `actor_id` menunjuk staf tertentu.
 *
 * Karena itu penyaringan dilakukan di sini, bukan di komponen Vue: yang
 * tidak pernah ikut ke props tidak bisa bocor lewat sumber halaman,
 * betapa pun rapinya template ditulis.
 */
class OrderTimeline
{
    /**
     * @return list<array{status: string, label: string, by: string, at: string}>
     */
    public function forClient(Order $order): array
    {
        $events = $order->events()
            /*
             * reorder() dulu: relasi events() membawa ->latest() untuk
             * papan admin, dan tanpa ini urutan di bawah hanya jadi
             * kunci kedua di belakang DESC-nya.
             *
             * Urut maju, karena linimasa dibaca sebagai cerita kemajuan
             * dan status terakhir — yang paling dicari — jatuh di ujung,
             * dekat tautan undangannya.
             */
            ->reorder()
            ->oldest()
            // Transisi beruntun dalam satu permintaan bisa punya
            // created_at yang sama persis.
            ->oldest('id')
            ->get();

        $timeline = [];

        foreach ($events as $event) {
            $timeline[] = [
                'status' => $event->to_status->value,
                'label' => $event->to_status->label(),
                'by' => $this->by($event->actor_type),
                'at' => $event->created_at?->toIso8601String() ?? '',
            ];
        }

        return $timeline;
    }

    /**
     * Nama petugas tidak pernah ikut.
     *
     * Customer tidak mengenal siapa pun di tim, dan menyebut nama staf di
     * halaman publik hanya memindahkan tanggung jawab tim ke satu orang.
     */
    private function by(ActorType $actor): string
    {
        return match ($actor) {
            ActorType::Client => 'Anda',
            ActorType::Admin => 'Tim UndanganKu',
            ActorType::System => 'Otomatis',
        };
    }
}
