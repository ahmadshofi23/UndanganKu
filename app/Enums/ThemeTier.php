<?php

declare(strict_types=1);

namespace App\Enums;

enum ThemeTier: string
{
    case Basic = 'basic';
    case Premium = 'premium';
    case Exclusive = 'exclusive';

    public function label(): string
    {
        return match ($this) {
            self::Basic => 'Basic',
            self::Premium => 'Premium',
            self::Exclusive => 'Exclusive',
        };
    }

    public function rank(): int
    {
        return match ($this) {
            self::Basic => 1,
            self::Premium => 2,
            self::Exclusive => 3,
        };
    }

    /** Paket tier X boleh memakai tema tier <= X (dokumen 04 §2). */
    public function allows(self $themeTier): bool
    {
        return $themeTier->rank() <= $this->rank();
    }
}
