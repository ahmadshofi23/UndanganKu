<?php

declare(strict_types=1);

namespace App\Enums;

enum PromoType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';

    public function label(): string
    {
        return match ($this) {
            self::Percent => 'Persentase',
            self::Fixed => 'Potongan Tetap',
        };
    }

    /** Hitung potongan dalam rupiah penuh, tidak pernah melebihi harga. */
    public function discountFor(int $amount, int $value): int
    {
        $discount = match ($this) {
            self::Percent => (int) round($amount * $value / 100),
            self::Fixed => $value,
        };

        return max(0, min($discount, $amount));
    }
}
