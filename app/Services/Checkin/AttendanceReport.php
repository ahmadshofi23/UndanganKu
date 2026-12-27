<?php

declare(strict_types=1);

namespace App\Services\Checkin;

use App\Enums\Attendance;
use App\Models\Guest;
use App\Models\GuestCheckin;
use App\Models\Invitation;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

/**
 * Rekap kehadiran hari H untuk admin (dokumen 16 §4.4).
 *
 * Berbeda dari `EventRecap` yang dikirim ke customer H+1: yang ini dibaca
 * saat acara masih berlangsung, jadi isinya angka yang berubah dan daftar
 * siapa yang baru datang — bukan rangkuman yang sudah selesai.
 */
class AttendanceReport
{
    /** @return array<string, mixed> */
    public function summary(Invitation $invitation): array
    {
        $checkins = GuestCheckin::query()
            ->whereIn('guest_id', $invitation->guests()->select('id'));

        $diundang = $invitation->guests()->count();
        $hadir = (clone $checkins)->count();

        return [
            'invited' => $diundang,
            'checked_in' => $hadir,
            'headcount' => (int) (clone $checkins)->sum('headcount'),
            'quota' => (int) $invitation->guests()->sum('quota'),

            /*
             * RSVP "hadir" yang belum datang. Angka yang paling berguna
             * saat acara berjalan: itu kursi yang sudah disiapkan tapi
             * masih kosong, dan panitia bisa menghubungi mereka.
             */
            'expected_absent' => $invitation->guests()
                ->whereHas('rsvp', fn ($q) => $q->where('attendance', Attendance::Hadir))
                ->whereDoesntHave('checkin')
                ->count(),

            // Datang tanpa menyatakan hadir. Angka ini yang membuat
            // katering meleset, jadi layak dilihat terpisah.
            'unexpected' => $invitation->guests()
                ->whereHas('checkin')
                ->where(fn ($q) => $q
                    ->whereDoesntHave('rsvp')
                    ->orWhereHas('rsvp', fn ($r) => $r->where('attendance', '!=', Attendance::Hadir)))
                ->count(),

            'last_checkin_at' => (clone $checkins)->max('checked_in_at'),
        ];
    }

    /**
     * Kehadiran per kategori tamu.
     *
     * @return array<int, array<string, mixed>>
     */
    public function byCategory(Invitation $invitation): array
    {
        return $invitation->guests()
            ->with(['category:id,name', 'checkin:id,guest_id,headcount'])
            ->get()
            ->groupBy(fn (Guest $g): string => $g->category->name ?? 'Tanpa kategori')
            ->map(fn (Collection $tamu, string $nama): array => [
                'name' => $nama,
                'invited' => $tamu->count(),
                'checked_in' => $tamu->filter(fn (Guest $g) => $g->checkin !== null)->count(),
                'headcount' => (int) $tamu->sum(fn (Guest $g) => $g->checkin->headcount ?? 0),
            ])
            ->sortByDesc('invited')
            ->values()
            ->all();
    }

    /**
     * Tamu yang baru saja datang.
     *
     * @return array<int, array<string, mixed>>
     */
    public function recent(Invitation $invitation, int $limit = 15): array
    {
        return GuestCheckin::query()
            ->with('guest:id,name,table_number,category_id', 'guest.category:id,name')
            ->whereIn('guest_id', $invitation->guests()->select('id'))
            ->orderByDesc('checked_in_at')
            ->limit($limit)
            ->get()
            ->map(fn (GuestCheckin $c): array => [
                'id' => $c->id,
                'name' => $c->guest->name,
                'category' => $c->guest->category?->name,
                'table_number' => $c->guest->table_number,
                'headcount' => $c->headcount,
                'by' => $c->checked_in_by,
                'at' => $c->checked_in_at->toIso8601String(),
                'time' => $c->checked_in_at->translatedFormat('H.i'),
            ])
            ->all();
    }

    /**
     * Semua tamu dengan keadaan kehadirannya, untuk ekspor.
     *
     * @return LazyCollection<int, Guest>
     */
    public function rows(Invitation $invitation): LazyCollection
    {
        /*
         * cursor(), bukan get(): daftar 500 tamu beserta relasinya tidak
         * perlu ada di memori sekaligus hanya untuk ditulis baris demi
         * baris ke berkas.
         */
        return $invitation->guests()
            ->with(['category:id,name', 'checkin', 'rsvp'])
            ->orderBy('name')
            ->cursor();
    }
}
