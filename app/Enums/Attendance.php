<?php

declare(strict_types=1);

namespace App\Enums;

enum Attendance: string
{
    case Hadir = 'hadir';
    case Tidak = 'tidak';
    case Ragu = 'ragu';

    public function label(): string
    {
        return match ($this) {
            self::Hadir => 'Hadir',
            self::Tidak => 'Tidak Hadir',
            self::Ragu => 'Masih Ragu',
        };
    }

    /** Dihitung dalam perkiraan jumlah hadir untuk katering. */
    public function countsTowardHeadcount(): bool
    {
        return $this === self::Hadir;
    }
}
