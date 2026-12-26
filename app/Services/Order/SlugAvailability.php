<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Models\Invitation;
use App\Models\Order;
use Illuminate\Support\Str;

/** Hasil pemeriksaan satu alamat undangan. */
final readonly class SlugVerdict
{
    /** @param array<int, string> $suggestions */
    public function __construct(
        public string $slug,
        public bool $available,
        public ?string $reason,
        public array $suggestions = [],
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'slug' => $this->slug,
            'available' => $this->available,
            'reason' => $this->reason,
            'suggestions' => $this->suggestions,
        ];
    }

    public function message(): ?string
    {
        return match ($this->reason) {
            'taken', 'reserved' => 'Sudah dipakai. Coba: '.implode(', ', $this->suggestions),
            'blocked' => 'Alamat ini tidak bisa dipakai, silakan pilih yang lain',
            'invalid' => 'Gunakan huruf kecil, angka, dan tanda hubung saja',
            default => null,
        };
    }
}

class SlugAvailability
{
    public function check(string $slug, ?int $ignoreOrderId = null): SlugVerdict
    {
        $slug = Str::lower(trim($slug));

        if (preg_match('/^[a-z0-9][a-z0-9-]{1,58}[a-z0-9]$/', $slug) !== 1) {
            return new SlugVerdict($slug, false, 'invalid');
        }

        /** @var array<int, string> $reserved */
        $reserved = config('undanganku.reserved_slugs', []);

        if (in_array($slug, $reserved, strict: true)) {
            return new SlugVerdict($slug, false, 'blocked', $this->suggest($slug));
        }

        // Undangan yang sudah ada selalu menang: slug-nya mungkin sudah
        // tersebar ke ratusan tamu.
        if (Invitation::bySlug($slug)->exists()) {
            return new SlugVerdict($slug, false, 'taken', $this->suggest($slug));
        }

        if ($this->reservedByAnotherOrder($slug, $ignoreOrderId)) {
            return new SlugVerdict($slug, false, 'reserved', $this->suggest($slug));
        }

        return new SlugVerdict($slug, true, null);
    }

    private function reservedByAnotherOrder(string $slug, ?int $ignoreOrderId): bool
    {
        return Order::query()
            ->whereRaw('lower(requested_slug) = ?', [$slug])
            ->where('slug_reserved_until', '>', now())
            ->when($ignoreOrderId, fn ($query) => $query->whereKeyNot($ignoreOrderId))
            ->exists();
    }

    /**
     * Tiga alternatif yang masih terbaca manusia, bukan slug + angka acak.
     *
     * @return array<int, string>
     */
    public function suggest(string $slug): array
    {
        $base = trim(preg_replace('/-+\d{4}$/', '', $slug) ?? $slug, '-');
        $year = now()->addYear()->year;

        $candidates = [
            "{$base}-{$year}",
            str_replace('-', '', $base),
            str_contains($base, '-')
                ? str_replace('-', '-and-', $base)
                : "{$base}-undangan",
        ];

        $accepted = [];

        foreach ($candidates as $candidate) {
            // Saran yang ternyata juga terpakai hanya membuang waktu
            // pelanggan, jadi tiap kandidat diperiksa dulu.
            if (! in_array($candidate, $accepted, strict: true) && $this->isFree($candidate)) {
                $accepted[] = $candidate;
            }
        }

        // Kalau ketiganya gagal, baru pakai akhiran angka yang pasti bebas.
        for ($n = 2; count($accepted) < 3 && $n < 12; $n++) {
            $candidate = "{$base}-{$n}";

            if (! in_array($candidate, $accepted, strict: true) && $this->isFree($candidate)) {
                $accepted[] = $candidate;
            }
        }

        return array_slice($accepted, 0, 3);
    }

    private function isFree(string $slug): bool
    {
        /** @var array<int, string> $reserved */
        $reserved = config('undanganku.reserved_slugs', []);

        return preg_match('/^[a-z0-9][a-z0-9-]{1,58}[a-z0-9]$/', $slug) === 1
            && ! in_array($slug, $reserved, strict: true)
            && ! Invitation::bySlug($slug)->exists()
            && ! $this->reservedByAnotherOrder($slug, null);
    }
}
