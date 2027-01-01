<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Nama antrean, satu-satunya tempat ejaannya hidup.
 *
 * Dipakai dua sisi yang harus selalu cocok: job menyebut antrean yang
 * dituju, dan config/horizon.php menyebut antrean yang dilayani
 * supervisor. Kalau keduanya berbeda satu huruf, job masuk Redis dan
 * tidak pernah diambil siapa pun — tanpa galat, tanpa entri di
 * failed_jobs, hanya foto yang selamanya tidak punya varian. Enum ini
 * membuat ketidakcocokan itu jadi galat PHP, bukan kebisuan.
 *
 * Pemisahannya bukan soal kerapian melainkan soal kepala antrean. Satu
 * antrean berarti satu impor 500 tamu atau satu PDF 2000 ucapan menahan
 * setiap notifikasi di belakangnya sampai selesai.
 */
enum Antrean: string
{
    /**
     * Pekerjaan pendek yang orang tunggu hasilnya.
     *
     * Notifikasi pesanan, surel pelanggan, pencatatan kunjungan. Tidak
     * ada yang berjalan lebih dari sedetik, dan semuanya terlihat
     * langsung oleh orang — jadi antrean ini tidak boleh kejatuhan
     * pekerjaan berat.
     */
    case Umum = 'default';

    /**
     * Pekerjaan gambar: berat memori, sengaja satu per satu.
     *
     * Dekode satu foto 24 MP butuh ~114 MB di luar manajer memori PHP
     * (lihat MediaDimensions). Worker tunggal di sini bukan keterbatasan
     * melainkan batas atas yang disengaja: berapa pun foto yang diunggah
     * serentak, hanya satu yang didekode pada satu waktu, dan puncak
     * memorinya bisa dihitung.
     */
    case Media = 'media';

    /**
     * Pekerjaan borongan yang lama tapi jarang.
     *
     * Impor daftar tamu dan render buku ucapan. Keduanya bisa berjalan
     * semenit lebih, keduanya dipicu satu orang yang sedang menunggu,
     * dan tidak apa-apa kalau saling mengantre — yang tidak boleh adalah
     * keduanya menahan notifikasi, atau menahan pemrosesan foto.
     */
    case Berkas = 'berkas';

    /** @return list<string> Urutan bebas; dipakai pengujian dan config. */
    public static function semua(): array
    {
        return array_map(static fn (self $a): string => $a->value, self::cases());
    }
}
