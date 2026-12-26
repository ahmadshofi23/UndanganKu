<?php

declare(strict_types=1);

namespace App\Enums;

enum GiftType: string
{
    case Bank = 'bank';
    case Ewallet = 'ewallet';
    case Qris = 'qris';
    case Address = 'address';

    public function label(): string
    {
        return match ($this) {
            self::Bank => 'Transfer Bank',
            self::Ewallet => 'Dompet Digital',
            self::Qris => 'QRIS',
            self::Address => 'Kirim ke Alamat',
        };
    }

    public function needsAccountNumber(): bool
    {
        return in_array($this, [self::Bank, self::Ewallet], strict: true);
    }
}
