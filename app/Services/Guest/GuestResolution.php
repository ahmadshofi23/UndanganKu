<?php

declare(strict_types=1);

namespace App\Services\Guest;

use App\Models\Guest;

/**
 * Hasil pembacaan ?to=. Hibrida: token tamu terdaftar lebih dulu, bila tidak
 * cocok diperlakukan sebagai nama mentah (dokumen 04 §3).
 */
final readonly class GuestResolution
{
    public function __construct(
        public ?Guest $guest,
        public string $displayName,
        public bool $isRegistered,
        public ?string $rawToken = null,
    ) {}

    public static function anonymous(string $fallback): self
    {
        return new self(null, $fallback, false);
    }

    public function quota(): int
    {
        return $this->guest->quota ?? 1;
    }

    public function tableNumber(): ?string
    {
        return $this->guest?->table_number;
    }

    /** Link yang dibagikan tamu tidak boleh membawa ?to= miliknya (dokumen 10 §5). */
    public function token(): ?string
    {
        return $this->guest?->token;
    }
}
