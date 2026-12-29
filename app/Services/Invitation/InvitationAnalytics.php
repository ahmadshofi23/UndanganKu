<?php

declare(strict_types=1);

namespace App\Services\Invitation;

use App\Enums\Attendance;
use App\Models\Invitation;
use App\Models\InvitationVisit;
use App\Models\Rsvp;
use Illuminate\Support\Carbon;

/**
 * Angka undangan untuk dibaca customer sendiri.
 *
 * Berbeda dari EventRecap yang menutup cerita sehari setelah acara, dan
 * dari AttendanceReport yang dipakai panitia di pintu masuk saat acara
 * berlangsung. Yang ini dibaca di antara keduanya: setelah undangan
 * terbit, saat customer masih bisa menindaklanjuti tamu yang belum
 * membuka atau belum menjawab.
 */
class InvitationAnalytics
{
    /** Panjang grafik harian. */
    public const DAYS = 14;

    /**
     * @return array{
     *     invited: int,
     *     opened: int,
     *     not_opened: int,
     *     views: int,
     *     rsvp_total: int,
     *     attending: int,
     *     declined: int,
     *     unsure: int,
     *     no_reply: int,
     *     headcount: int,
     *     wishes: int,
     * }
     */
    public function summary(Invitation $invitation): array
    {
        $rsvps = Rsvp::where('invitation_id', $invitation->id);

        $invited = $invitation->guests()->count();
        $opened = $invitation->guests()->whereNotNull('opened_at')->count();

        return [
            'invited' => $invited,
            'opened' => $opened,

            /*
             * Yang belum membuka adalah angka paling berguna di halaman
             * ini: satu-satunya yang masih bisa ditindaklanjuti customer.
             */
            'not_opened' => $invited - $opened,

            /*
             * view_count dipakai, bukan jumlah baris kunjungan:
             * `undanganku:pangkas` membuang baris yang lebih tua dari
             * retention.visits_days, penghitungnya tidak dikurangi.
             *
             * Komentar ini dulu menyatakan pemangkasan itu sudah ada
             * padahal job-nya belum pernah dibuat — ditulis dari dokumen
             * 12, bukan dari kode.
             */
            'views' => $invitation->view_count,

            'rsvp_total' => (clone $rsvps)->count(),
            'attending' => (clone $rsvps)->where('attendance', Attendance::Hadir)->count(),
            'declined' => (clone $rsvps)->where('attendance', Attendance::Tidak)->count(),
            'unsure' => (clone $rsvps)->where('attendance', Attendance::Ragu)->count(),

            /*
             * Dihitung dari tamu yang tidak punya balasan, bukan dari
             * selisih jumlah: balasan bisa datang dari nama yang diketik
             * sendiri dan tidak ada di daftar tamu, jadi pengurangan bisa
             * menghasilkan angka minus.
             */
            'no_reply' => $invitation->guests()->whereDoesntHave('rsvp')->count(),

            // Jumlah orang, bukan jumlah balasan: satu balasan bisa
            // membawa lima orang, dan itu yang dipakai untuk katering.
            'headcount' => (int) (clone $rsvps)
                ->where('attendance', Attendance::Hadir)->sum('headcount'),

            'wishes' => (clone $rsvps)->approved()->withMessage()->count(),
        ];
    }

    /**
     * Kunjungan per hari, dua minggu terakhir.
     *
     * @return list<array{date: string, label: string, visits: int}>
     */
    public function daily(Invitation $invitation, int $days = self::DAYS): array
    {
        $zone = (string) config('undanganku.display_timezone');

        $counts = InvitationVisit::query()
            ->where('invitation_id', $invitation->id)
            ->where('created_at', '>=', Carbon::now($zone)->subDays($days - 1)->startOfDay())
            /*
             * Dikelompokkan menurut tanggal setempat, bukan UTC. Undangan
             * paling sering dibuka malam hari, dan setelah 17.00 WIB itu
             * sudah hari berikutnya menurut jam server.
             */
            /*
             * Zona waktu diikat sebagai parameter, bukan disisipkan ke
             * teks SQL: nilainya datang dari konfigurasi, dan konfigurasi
             * bukan alasan untuk membangun kueri dengan sambungan teks.
             */
            ->selectRaw('date(created_at at time zone ?) as hari, count(*) as jumlah', [$zone])
            ->groupBy('hari')
            ->orderBy('hari')
            ->get()
            ->pluck('jumlah', 'hari');

        $harian = [];

        // Hari tanpa kunjungan tetap masuk sebagai nol. Kalau dilewati,
        // grafiknya memampatkan jeda sepi dan memberi kesan ramai merata.
        for ($i = $days - 1; $i >= 0; $i--) {
            $hari = Carbon::now($zone)->subDays($i);
            $kunci = $hari->toDateString();

            $harian[] = [
                'date' => $kunci,
                'label' => $hari->translatedFormat('j M'),
                'visits' => (int) ($counts[$kunci] ?? 0),
            ];
        }

        return $harian;
    }
}
