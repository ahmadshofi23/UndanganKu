<?php

declare(strict_types=1);

namespace App\Services\Checkin;

use App\Models\Guest;
use App\Models\Invitation;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Ekspor daftar hadir sebagai XLSX (dokumen 16 §4.4).
 *
 * openspout menulis mengalir ke berkas, baris demi baris, jadi daftar 500
 * tamu tidak pernah ada di memori sekaligus. Itu alasan paket ini dipilih
 * sejak awal, bukan PhpSpreadsheet.
 */
class AttendanceExport
{
    private const HEADERS = [
        'Nama',
        'Kategori',
        'Meja',
        'Kuota',
        'RSVP',
        'Jumlah RSVP',
        'Hadir',
        'Waktu Check-in',
        'Jumlah Hadir',
        'Dicatat Oleh',
        'Telepon',
    ];

    public function __construct(
        private readonly AttendanceReport $report,
    ) {}

    /** Tulis ke berkas dan kembalikan path-nya. */
    public function write(Invitation $invitation, string $path): string
    {
        $writer = new Writer;
        $writer->openToFile($path);

        $tebal = (new Style)->withFontBold(true);
        $writer->addRow(new Row(array_map(
            static fn (string $judul): Cell => Cell::fromValue($judul, $tebal),
            self::HEADERS,
        )));

        foreach ($this->report->rows($invitation) as $guest) {
            /*
             * detectFormulas: false. Tanpa itu, nama atau catatan yang
             * diawali "=" ditulis sebagai rumus — isinya hilang di mata
             * yang membuka berkas, dan di Excel sebagian rumus berjalan
             * sendiri saat dibuka. Tidak ada apa pun di daftar tamu yang
             * pernah dimaksudkan sebagai rumus.
             */
            $writer->addRow(Row::fromValues($this->row($guest), detectFormulas: false));
        }

        $writer->close();

        return $path;
    }

    public function filename(Invitation $invitation): string
    {
        $slug = preg_replace('/[^a-z0-9]+/i', '-', $invitation->slug) ?? 'undangan';

        return 'daftar-hadir-'.strtolower(trim($slug, '-')).'-'.now()->format('Ymd-Hi').'.xlsx';
    }

    /**
     * Satu baris tamu.
     *
     * @return array<int, string|int>
     */
    private function row(Guest $guest): array
    {
        $checkin = $guest->checkin;
        $rsvp = $guest->rsvp;

        return [
            $guest->name,
            $guest->category->name ?? '',
            $guest->table_number ?? '',
            $guest->quota,
            $rsvp?->attendance->label() ?? 'Belum menjawab',
            $rsvp->headcount ?? '',
            $checkin === null ? 'Tidak' : 'Ya',
            /*
             * Waktu ditulis sebagai teks, bukan sebagai tanggal Excel.
             * Kolom tanggal akan ditafsirkan ulang mengikuti setelan
             * regional yang membuka berkasnya, dan daftar hadir yang
             * jamnya bergeser lebih buruk daripada teks yang apa adanya.
             */
            $checkin?->checked_in_at->translatedFormat('d/m/Y H:i') ?? '',
            $checkin->headcount ?? '',
            $checkin->checked_in_by ?? '',
            // Telepon ikut: ini data tamu milik admin sendiri, dan daftar
            // hadir tanpa nomor tidak bisa dipakai menghubungi siapa pun.
            $guest->phone ?? '',
        ];
    }
}
