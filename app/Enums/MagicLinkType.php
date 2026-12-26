<?php

declare(strict_types=1);

namespace App\Enums;

enum MagicLinkType: string
{
    case DataIntake = 'data_intake';
    case Review = 'review';

    public function label(): string
    {
        return match ($this) {
            self::DataIntake => 'Pengisian Data',
            self::Review => 'Review',
        };
    }

    /** Masa berlaku bawaan dalam hari (dokumen 12 §1). */
    public function defaultTtlDays(): int
    {
        return match ($this) {
            self::DataIntake => (int) config('undanganku.magic_link_ttl_days', 30),
            self::Review => (int) config('undanganku.review_link_ttl_days', 14),
        };
    }

    public function routeName(): string
    {
        return match ($this) {
            self::DataIntake => 'intake.show',
            self::Review => 'review.show',
        };
    }
}
