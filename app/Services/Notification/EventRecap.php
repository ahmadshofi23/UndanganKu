<?php

declare(strict_types=1);

namespace App\Services\Notification;

use App\Enums\Attendance;
use App\Models\GuestCheckin;
use App\Models\Invitation;
use App\Models\Rsvp;

/**
 * Angka-angka untuk rekap sehari setelah acara.
 *
 * Yang dilaporkan adalah RSVP — siapa yang **menyatakan** akan datang —
 * bukan siapa yang benar-benar hadir. Scanner check-in (Fase 4.2) belum
 * ada, jadi angka kehadiran sungguhan hanya muncul kalau memang ada
 * datanya. Menyebut angka RSVP sebagai "yang hadir" akan membuat customer
 * memakainya untuk hal-hal yang tidak ditopangnya, seperti menagih
 * katering.
 */
class EventRecap
{
    /**
     * @return array{
     *     invited: int,
     *     opened: int,
     *     rsvp_total: int,
     *     attending: int,
     *     declined: int,
     *     unsure: int,
     *     headcount: int,
     *     checked_in: int,
     *     checked_in_headcount: int,
     *     wishes: int,
     *     latest_wishes: array<int, array{name: string, message: string}>,
     * }
     */
    public function for(Invitation $invitation): array
    {
        $rsvps = Rsvp::where('invitation_id', $invitation->id);

        $checkins = GuestCheckin::whereIn(
            'guest_id',
            $invitation->guests()->select('id'),
        );

        return [
            'invited' => $invitation->guests()->count(),
            'opened' => $invitation->guests()->whereNotNull('opened_at')->count(),

            'rsvp_total' => (clone $rsvps)->count(),
            'attending' => (clone $rsvps)->where('attendance', Attendance::Hadir)->count(),
            'declined' => (clone $rsvps)->where('attendance', Attendance::Tidak)->count(),
            'unsure' => (clone $rsvps)->where('attendance', Attendance::Ragu)->count(),

            // Jumlah orang, bukan jumlah balasan: satu balasan bisa membawa
            // lima orang, dan itulah angka yang dipakai untuk katering.
            'headcount' => (int) (clone $rsvps)
                ->where('attendance', Attendance::Hadir)->sum('headcount'),

            'checked_in' => (clone $checkins)->count(),
            'checked_in_headcount' => (int) (clone $checkins)->sum('headcount'),

            'wishes' => (clone $rsvps)->approved()->withMessage()->count(),
            'latest_wishes' => $this->wishes($invitation),
        ];
    }

    /**
     * Beberapa ucapan untuk dibaca langsung di email.
     *
     * Hanya yang sudah dimoderasi: ucapan yang belum disetujui belum
     * tentu layak dibaca, dan email tidak bisa ditarik kembali.
     *
     * @return array<int, array{name: string, message: string}>
     */
    private function wishes(Invitation $invitation): array
    {
        return Rsvp::where('invitation_id', $invitation->id)
            ->approved()
            ->withMessage()
            ->publicOrder()
            ->limit(5)
            ->get()
            ->map(fn (Rsvp $rsvp): array => [
                'name' => $rsvp->name,
                'message' => mb_strimwidth((string) $rsvp->message, 0, 220, '…'),
            ])
            ->all();
    }
}
