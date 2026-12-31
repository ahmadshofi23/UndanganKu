<?php

declare(strict_types=1);

namespace App\Services\Invitation;

use App\Jobs\RenderWishBook;
use App\Models\Invitation;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Jalur unduh buku ucapan, dipakai admin maupun customer.
 *
 * Keduanya punya penjaga akses yang berbeda — kebijakan untuk admin,
 * tanda tangan URL untuk customer — tapi keputusan "kirim dari simpanan,
 * render sekarang, atau antrekan" harus sama persis di dua tempat. Kalau
 * tidak, cepat atau lambat salah satunya akan merender 2000 ucapan di
 * dalam permintaan lagi, dan yang ketahuan lebih dulu biasanya yang
 * jarang dipakai.
 *
 * Saat berkasnya belum jadi, yang dikirim bukan pengalihan melainkan
 * halaman tunggu yang memuat ulang dirinya sendiri ke URL yang sama.
 * Itu disengaja: tautan customer bertanda tangan dan halaman lacak
 * di-render lewat POST, jadi mengembalikannya ke sana berarti ia harus
 * mengetik ulang kode dan nomor. Memuat ulang URL unduhan tidak
 * memerlukan keadaan apa pun — begitu berkasnya ada, permintaan
 * berikutnya langsung membawanya.
 */
final class WishBookDelivery
{
    public function __construct(
        private readonly WishBook $book,
        private readonly Request $request,
    ) {}

    public function __invoke(Invitation $invitation): Response
    {
        // Sudah pernah dirender untuk isi yang sama persis: langsung kirim.
        if ($this->book->siap($invitation)) {
            return $this->kirim($invitation);
        }

        /*
         * Buku kecil tetap dirender di sini. Di bawah ambang, menunggu
         * antrean hanya menukar satu detik menunggu dengan satu halaman
         * tunggu dan satu kali muat ulang — lebih lambat bagi yang
         * memakainya, padahal tidak ada worker yang terselamatkan.
         */
        if (! $this->book->perluAntrean($invitation)) {
            $this->book->store($invitation);

            return $this->kirim($invitation);
        }

        RenderWishBook::dispatch($invitation->id, $this->book->fingerprint($invitation));

        return response()->view('wish-book.menyiapkan', [
            'jumlah' => $this->book->jumlah($invitation),
            'url' => $this->request->fullUrl(),
        ], Response::HTTP_ACCEPTED);
    }

    private function kirim(Invitation $invitation): Response
    {
        return $this->book->disk()->download(
            $this->book->path($invitation),
            $this->book->filename($invitation),
        );
    }
}
