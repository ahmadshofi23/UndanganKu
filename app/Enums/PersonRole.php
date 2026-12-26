<?php

declare(strict_types=1);

namespace App\Enums;

enum PersonRole: string
{
    case Groom = 'groom';
    case Bride = 'bride';
    case Child = 'child';
    case Graduate = 'graduate';
    case Celebrant = 'celebrant';
    case Parent = 'parent';

    public function label(): string
    {
        return match ($this) {
            self::Groom => 'Mempelai Pria',
            self::Bride => 'Mempelai Wanita',
            self::Child => 'Ananda',
            self::Graduate => 'Wisudawan',
            self::Celebrant => 'Yang Berulang Tahun',
            self::Parent => 'Orang Tua',
        };
    }
}
