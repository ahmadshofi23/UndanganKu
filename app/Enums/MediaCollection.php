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

    /** Dihitung terhadap batas max_photos paket. */
    public function countsTowardPhotoQuota(): bool
    {
        return in_array($this, [self::Cover, self::Gallery], strict: true);
    }
}
