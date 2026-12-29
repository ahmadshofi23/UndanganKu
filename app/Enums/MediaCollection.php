<?php

declare(strict_types=1);

namespace App\Enums;

enum MediaCollection: string
{
    case Cover = 'cover';
    case Gallery = 'gallery';
    case Music = 'music';
    case Qris = 'qris';
    case Ornament = 'ornament';
    case Og = 'og';

    public function label(): string
    {
        return match ($this) {
            self::Cover => 'Foto Sampul',
            self::Gallery => 'Galeri',
            self::Music => 'Musik',
            self::Qris => 'QRIS',
            self::Ornament => 'Ornamen',
            self::Og => 'Gambar Pratinjau',
        };
    }

    /**
     * Dihitung terhadap batas max_photos paket.
     *
     * Galeri saja. Sampul tidak ikut: setiap undangan punya tepat satu,
     * ia bagian dari susunan temanya dan bukan jatah yang bisa dibelanjakan
     * pelanggan. Menghitungnya membuat paket Basic berarti lima foto
     * galeri, bukan enam.
     *
     * Metode ini sempat menyebut Cover juga, tapi tidak pernah dipanggil:
     * kedua controller unggahan menuliskan sendiri aturannya dan hanya
     * menghitung galeri. Dua sumber untuk satu aturan, dan yang tidak
     * dipakai itulah yang keliru. Sekarang keduanya memanggil ke sini.
     */
    public function countsTowardPhotoQuota(): bool
    {
        return $this === self::Gallery;
    }
}
