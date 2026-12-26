<?php

declare(strict_types=1);

namespace App\Enums;

enum ActorType: string
{
    case Admin = 'admin';
    case Client = 'client';
    case System = 'system';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Client => 'Customer',
            self::System => 'Sistem',
        };
    }
}
