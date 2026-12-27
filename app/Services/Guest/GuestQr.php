<?php

declare(strict_types=1);

namespace App\Services\Guest;

use App\Models\Guest;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * QR code per tamu untuk check-in hari H (dokumen 01 §qr_guest).
 *
 * Isinya token tamu, bukan URL. Alasannya:
 *
 * 1. QR berisi URL yang dipindai kamera bawaan ponsel akan **membuka**
 *    sesuatu. Kalau itu URL undangan, petugas yang memindai malah membuka
 *    undangan tamu — lambat dan membingungkan di pintu masuk. Kalau itu
 *    URL check-in, siapa pun yang memotret layar tamu bisa menembaknya
 *    dari mana saja; check-in harus dilakukan petugas yang sudah masuk
 *    dengan PIN (Fase 4.2), jadi URL tidak menambah apa pun selain
 *    permukaan serang.
 * 2. Token telanjang pun tidak cukup. Petugas memindai dalam keadaan
 *    terburu-buru, cahaya remang, dan di sekitarnya ada QR lain — tiket
 *    parkir, barcode minuman, QR sistem lain. Tanpa penanda, pemindai
 *    hanya bisa bilang "tamu tidak ditemukan" untuk barcode sekaleng teh.
 *    Dengan penanda, ia bisa bilang "ini bukan QR tamu", yang memberi
 *    tahu petugas apa yang harus dilakukan berikutnya.
 */
class GuestQr
{
    /**
     * Penanda skema. Angkanya versi: kalau isi QR berubah bentuk nanti,
     * QR lama yang sudah dicetak tetap bisa dikenali sebagai QR lama.
     */
    public const PREFIX = 'UK1:';

    public function payload(Guest $guest): string
    {
        return self::PREFIX.$guest->token;
    }

    /**
     * Baca kembali token dari hasil pindai.
     *
     * Dipakai pemindai Fase 4.2. Mengembalikan null untuk apa pun yang
     * bukan QR tamu, supaya pemanggilnya bisa membedakan "QR asing" dari
     * "tamu tidak ditemukan".
     */
    public function tokenFrom(string $scanned): ?string
    {
        $scanned = trim($scanned);

        if (! str_starts_with($scanned, self::PREFIX)) {
            return null;
        }

        $token = substr($scanned, strlen(self::PREFIX));

        // Token tamu selalu 10 karakter alfanumerik (Guest::generateToken).
        return preg_match('/^[A-Za-z0-9]{10}$/', $token) === 1 ? $token : null;
    }

    /**
     * QR sebagai SVG, siap ditanam langsung di halaman.
     *
     * SVG inline, bukan berkas: tidak ada permintaan tambahan, tidak ada
     * yang perlu disimpan, dan QR tetap tampil setelah halaman dimuat
     * meski sinyal di gedung resepsi hilang — persis saat ia dibutuhkan.
     *
     * Koreksi kesalahan tinggi (30%). Isinya cuma 14 karakter, jadi
     * levelnya praktis gratis, dan yang dipindai adalah layar ponsel
     * berisi sidik jari dan pantulan lampu.
     */
    public function svg(Guest $guest, int $size = 220): string
    {
        $writer = new Writer(new ImageRenderer(
            // Zona tenang 4 modul sesuai spesifikasi QR. Pemindai
            // umumnya memaafkan yang lebih sempit, tapi yang memindai di
            // sini adalah ponsel petugas di pintu masuk yang remang.
            new RendererStyle($size, margin: 4),
            new SvgImageBackEnd,
        ));

        $svg = $writer->writeString($this->payload($guest), 'UTF-8', ErrorCorrectionLevel::H());

        // Prolog XML tidak sah di tengah dokumen HTML; sebagian parser
        // menampilkannya sebagai teks.
        return trim(preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg) ?? $svg);
    }
}
