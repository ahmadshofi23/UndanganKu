<?php

declare(strict_types=1);

namespace App\Services\Media;

/**
 * Batas ukuran sisi untuk foto yang diunggah.
 *
 * Satu-satunya tempat angka ini hidup. Batas byte (`max:10240` di portal,
 * `max:12288` di admin) tidak cukup untuk menjaga memori: yang menentukan
 * besar buffer saat gambar didekode adalah jumlah piksel, bukan ukuran
 * berkas terkompresi. Diukur pada ProcessInvitationMedia dengan driver GD:
 *
 *   2048x1536  (3 MP)  →  +29 MB
 *   4032x3024 (12 MP)  →  +65 MB
 *   6000x4000 (24 MP)  → +114 MB
 *   8000x6000 (48 MP)  → +193 MB
 *
 * Berkas 8000x6000 pada contoh di atas hanya 1,9 MB di disk, jadi ia lolos
 * batas byte tanpa hambatan. Dan lonjakan memorinya tidak tertangkap oleh
 * apa pun: libgd mengalokasikan buffer piksel di luar manajer memori Zend,
 * sehingga `memory_limit` PHP tidak membatasinya dan penjaga `memory` milik
 * Horizon — yang membaca memory_get_usage() — tidak pernah melihatnya.
 * Worker hanya mati tanpa penjelasan ketika kernel kehabisan memori.
 *
 * MAKS_SISI 6000 dipilih supaya berkas kamera full-frame 24 MP (6000x4000)
 * yang lazim diserahkan fotografer pernikahan tetap diterima; yang ditolak
 * hanya yang di atas itu, dan foto sebesar itu tidak pernah berguna karena
 * varian terbesar yang dibuat hanya 1200 piksel.
 */
final class MediaDimensions
{
    /** Sisi terpanjang yang masih diterima. */
    public const MAKS_SISI = 6000;

    /**
     * Sisi terpendek yang masih layak dipakai.
     *
     * Hanya untuk unggahan customer. Admin kadang memasang berkas kecil
     * yang memang kecil — QRIS, misalnya — dan menolaknya tidak membantu
     * siapa pun.
     */
    public const MIN_SISI = 800;

    public const PESAN = 'Ukuran foto tidak cocok. Sisi terpendek minimal 800 piksel agar tidak pecah, dan sisi terpanjang maksimal 6000 piksel.';

    public const PESAN_MAKS = 'Foto terlalu besar. Sisi terpanjang maksimal 6000 piksel. Perkecil dulu, lalu unggah lagi.';

    /** Aturan untuk unggahan customer: ada batas bawah dan batas atas. */
    public static function rule(): string
    {
        return sprintf(
            'dimensions:min_width=%d,max_width=%d,max_height=%d',
            self::MIN_SISI,
            self::MAKS_SISI,
            self::MAKS_SISI,
        );
    }

    /** Aturan untuk unggahan admin: batas atas saja. */
    public static function ruleMaksSaja(): string
    {
        return sprintf(
            'dimensions:max_width=%d,max_height=%d',
            self::MAKS_SISI,
            self::MAKS_SISI,
        );
    }
}
