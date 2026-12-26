<?php

declare(strict_types=1);

namespace App\Services\Calendar;

use App\Models\InvitationEvent;

/**
 * Berkas .ics dibuat sendiri, bukan lewat paket, karena kebutuhannya satu
 * VEVENT sederhana dan tiap dependensi menambah berat (dokumen 02).
 */
class IcsBuilder
{
    public function build(InvitationEvent $event, string $title): string
    {
        $uid = sprintf('uk-%d-%s@%s', $event->id, $event->invitation_id, parse_url(config('app.url'), PHP_URL_HOST) ?: 'undanganku');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//UndanganKu//Undangan Digital//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            "UID:{$uid}",
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$event->starts_at->utc()->format('Ymd\THis\Z'),
            'DTEND:'.$event->effectiveEnd()->utc()->format('Ymd\THis\Z'),
            'SUMMARY:'.$this->escape("{$event->name} — {$title}"),
            'LOCATION:'.$this->escape(trim("{$event->venue_name}, {$event->address}", ', ')),
        ];

        if ($event->note) {
            $lines[] = 'DESCRIPTION:'.$this->escape($event->note);
        }

        $lines = [...$lines, 'BEGIN:VALARM', 'TRIGGER:-P1D', 'ACTION:DISPLAY',
            'DESCRIPTION:'.$this->escape($event->name), 'END:VALARM',
            'END:VEVENT', 'END:VCALENDAR'];

        return implode("\r\n", array_map($this->fold(...), $lines))."\r\n";
    }

    private function escape(string $value): string
    {
        return str_replace(
            ['\\', "\n", ';', ','],
            ['\\\\', '\\n', '\\;', '\\,'],
            trim($value),
        );
    }

    /** RFC 5545: baris maksimal 75 oktet, sambungan diawali satu spasi. */
    private function fold(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }

        $parts = str_split($line, 73);

        return array_shift($parts)."\r\n ".implode("\r\n ", $parts);
    }
}
