<?php

declare(strict_types=1);

namespace App\Enums;

enum ThemeStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Published => 'Terbit',
            self::Retired => 'Dipensiunkan',
        };
    }

    /** Tema pensiun tetap melayani undangan lama, tapi hilang dari katalog. */
    public function isSelectable(): bool
    {
        return $this === self::Published;
    }
}
