<?php

declare(strict_types=1);

namespace App\Services\Checkin;

use App\Models\Guest;
use App\Models\GuestCheckin;
use App\Models\Invitation;
use Illuminate\Support\Carbon;

/**
 * Meja penerima tamu: daftar tamu untuk dipegang luring, dan pencatatan
 * kehadiran yang aman diulang (dokumen 04 §6, dokumen 08 §8).
 */
class CheckinDesk
{
    /**
     * Selisih jam ponsel yang masih dimaafkan.
     *
     * Petugas boleh mencatat saat sinyal mati, jadi waktunya datang dari
     * ponsel petugas. Jam ponsel bisa salah, dan waktu kedatangan yang
     * salah lebih buruk daripada waktu yang kasar tapi masuk akal.
     */
    private const SKEW_TOLERANCE_MINUTES = 5;

    /**
     * Seluruh tamu undangan ini, cukup untuk bekerja tanpa jaringan.
     *
     * Dikirim sekali saat petugas masuk, lalu disimpan di ponselnya.
     * Pemindaian di gedung resepsi tidak boleh menunggu jaringan yang
     * memang sering tidak ada di sana: tamu berdiri di depan petugas, dan
     * jawabannya harus muncul sekarang.
     *
     * @return array<int, array<string, mixed>>
     */
    public function roster(Invitation $invitation): array
    {
        return $invitation->guests()
            ->with(['category:id,name', 'checkin:id,guest_id,checked_in_at,headcount,checked_in_by'])
            ->orderBy('name')
            ->get()
            ->map(fn (Guest $guest): array => [
                'token' => $guest->token,
                'name' => $guest->name,
                'category' => $guest->category?->name,
                'table_number' => $guest->table_number,
                'quota' => $guest->quota,
                'is_vip' => $guest->is_vip,
                'note' => $guest->note,
                'checked_in_at' => $guest->checkin?->checked_in_at?->toIso8601String(),
                'headcount' => $guest->checkin?->headcount,
                'checked_in_by' => $guest->checkin?->checked_in_by,
            ])
            ->all();
    }

    /**
     * Catat kehadiran. Aman diulang.
     *
     * Tamu yang sudah tercatat tidak ditolak: petugas yang memutuskan,
     * bukan sistem (dokumen 04 §6). Antrean luring juga bisa mengirim
     * catatan yang sama dua kali setelah sinyal pulih, dan itu tidak boleh
     * berubah jadi galat di layar petugas.
     *
     * @return array{guest: Guest, checkin: GuestCheckin, already: bool}
     */
    public function checkIn(
        Guest $guest,
        int $headcount,
        ?string $by = null,
        ?Carbon $at = null,
        ?Carbon $notBefore = null,
    ): array {
        $existing = $guest->checkin()->first();

        if ($existing !== null) {
            /*
             * Jumlah orang yang lebih besar tetap diterima: rombongan
             * sering masuk bertahap, dan petugas memindai ulang untuk
             * menambahkan yang menyusul. Yang lebih kecil diabaikan supaya
             * pengiriman ulang dari antrean luring tidak mengurangi angka
             * yang sudah dikoreksi petugas.
             */
            if ($headcount > $existing->headcount) {
                $existing->forceFill(['headcount' => $headcount])->save();
            }

            return ['guest' => $guest, 'checkin' => $existing, 'already' => true];
        }

        $checkin = GuestCheckin::query()->create([
            'guest_id' => $guest->id,
            'checked_in_at' => $this->resolveTime($at, $notBefore),
            'checked_in_by' => $by,
            'headcount' => $headcount,
        ]);

        return ['guest' => $guest, 'checkin' => $checkin, 'already' => false];
    }

    /**
     * Waktu yang dipercaya.
     *
     * Jam ponsel petugas dipakai supaya tamu yang datang saat sinyal mati
     * tidak semuanya tercatat masuk pada detik sinyal pulih — itu akan
     * membuat seluruh garis waktu kedatangan tidak berarti. Tapi jam yang
     * ngawur juga tidak boleh ditulis: di luar rentang yang masuk akal,
     * waktu server yang dipakai.
     */
    private function resolveTime(?Carbon $at, ?Carbon $notBefore): Carbon
    {
        if ($at === null) {
            return now();
        }

        $terlaluJauhKeDepan = $at->greaterThan(now()->addMinutes(self::SKEW_TOLERANCE_MINUTES));

        // Tidak mungkin tamu tercatat sebelum petugasnya masuk kerja.
        $sebelumSesi = $notBefore !== null && $at->lessThan($notBefore);

        return $terlaluJauhKeDepan || $sebelumSesi ? now() : $at;
    }

    /** @return array<string, int> */
    public function recap(Invitation $invitation): array
    {
        $checkins = GuestCheckin::query()
            ->whereIn('guest_id', $invitation->guests()->select('id'));

        return [
            'invited' => $invitation->guests()->count(),
            'checked_in' => (clone $checkins)->count(),
            'headcount' => (int) (clone $checkins)->sum('headcount'),
        ];
    }
}
