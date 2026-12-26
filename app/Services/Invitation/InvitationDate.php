<?php

declare(strict_types=1);

namespace App\Services\Invitation;

use App\Models\InvitationEvent;
use Carbon\CarbonInterface;

/**
 * Pemformatan tanggal & waktu acara. Selalu memakai zona acara, bukan zona
 * peramban tamu (dokumen 10 §3).
 */
class InvitationDate
{
    private const DAYS = [
        1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
        5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
    ];

    private const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /** "Sabtu, 12 Juni 2027" */
    public function long(CarbonInterface $date): string
    {
        return sprintf(
            '%s, %d %s %d',
            self::DAYS[$date->dayOfWeekIso],
            $date->day,
            self::MONTHS[$date->month],
            $date->year,
        );
    }

    /** "12 Juni 2027" */
    public function medium(CarbonInterface $date): string
    {
        return sprintf('%d %s %d', $date->day, self::MONTHS[$date->month], $date->year);
    }

    /** "12.06.2027" */
    public function numeric(CarbonInterface $date): string
    {
        return $date->format('d.m.Y');
    }

    public function format(CarbonInterface $date, string $style): string
    {
        return match ($style) {
            'short', 'medium' => $this->medium($date),
            'numeric' => $this->numeric($date),
            default => $this->long($date),
        };
    }

    /** "08.00 - 11.00 WIB" atau "19.00 WIB sampai selesai" */
    public function timeRange(InvitationEvent $event, string $format = '24h'): string
    {
        $pattern = $format === '12h' ? 'g.i A' : 'H.i';
        $start = $event->startsAtLocal()->format($pattern);
        $zone = $event->timezoneLabel();
        $end = $event->endsAtLocal();

        if ($end === null) {
            return "{$start} {$zone} ".__('invitation.events.until_finished');
        }

        return "{$start} - {$end->format($pattern)} {$zone}";
    }

    /** Dipakai og:description. */
    public function ogDescription(?InvitationEvent $event): string
    {
        if ($event === null) {
            return '';
        }

        return $this->long($event->startsAtLocal());
    }
}
