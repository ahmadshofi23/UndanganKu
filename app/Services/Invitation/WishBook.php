<?php

declare(strict_types=1);

namespace App\Services\Invitation;

use App\Models\Invitation;
use App\Models\Rsvp;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfDocument;
use Illuminate\Support\Str;

/**
 * Buku ucapan sebagai PDF.
 *
 * Hanya ucapan yang sudah disetujui yang ikut. Itu bukan sekadar
 * cerminan apa yang tampil di halaman undangan: ucapan yang belum
 * dimoderasi bisa berisi apa saja, dan berkas ini dibuat untuk disimpan
 * dan dicetak — sesuatu yang tidak bisa ditarik kembali setelah terkirim.
 */
class WishBook
{
    /**
     * Urutan terbit; yang lama lebih dulu.
     *
     * @return list<array{name: string, message: string, at: string, attendance: string|null}>
     */
    public function wishes(Invitation $invitation): array
    {
        $rsvps = Rsvp::where('invitation_id', $invitation->id)
            ->approved()
            ->withMessage()
            /*
             * Kronologis, bukan publicOrder(). Di halaman undangan yang
             * terbaru di atas supaya tamu melihat yang segar; sebuah buku
             * dibaca dari awal, dan ucapan yang dipaku ke atas kehilangan
             * artinya begitu lepas dari halamannya.
             */
            ->oldest('id')
            ->get();

        $ucapan = [];

        foreach ($rsvps as $rsvp) {
            $ucapan[] = [
                'name' => $this->readable($rsvp->name),
                'message' => $this->readable((string) $rsvp->message),
                'at' => $rsvp->created_at?->timezone(
                    (string) config('undanganku.display_timezone')
                )->translatedFormat('j F Y') ?? '',
                'attendance' => $rsvp->attendance?->label(),
            ];
        }

        return $ucapan;
    }

    /**
     * Buang apa yang tidak bisa digambar fontnya.
     *
     * Dompdf hanya membawa DejaVu, dan DejaVu tidak punya emoji. Titik
     * kode di luar BMP tidak keluar sebagai kotak kosong yang sopan —
     * pasangan surrogate-nya tergambar sebagai dua glif sampah. Di buku
     * yang dicetak dan disimpan, hilang lebih baik daripada jadi
     * coretan di tengah kalimat.
     */
    private function readable(string $text): string
    {
        $bersih = preg_replace(
            '/[\x{1F000}-\x{1FAFF}\x{1F000}-\x{10FFFF}\x{FE0F}\x{200D}]/u',
            '',
            $text,
        ) ?? $text;

        // Rapatkan spasi yang ditinggalkan emoji yang dibuang.
        return trim(preg_replace('/ {2,}/', ' ', $bersih) ?? $bersih);
    }

    public function render(Invitation $invitation): PdfDocument
    {
        return Pdf::loadView('pdf.wish-book', [
            'title' => $this->title($invitation),
            'date' => $invitation->events()->oldest('starts_at')->first()
                ?->starts_at?->timezone((string) config('undanganku.display_timezone'))
                ->translatedFormat('l, j F Y'),
            'wishes' => $this->wishes($invitation),
        ])->setPaper('a5');
    }

    public function filename(Invitation $invitation): string
    {
        return 'buku-ucapan-'.$invitation->slug.'-'.now()->format('Ymd').'.pdf';
    }

    private function title(Invitation $invitation): string
    {
        $judul = trim($invitation->title);

        return $judul !== '' ? $judul : Str::headline($invitation->slug);
    }
}
