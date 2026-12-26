<?php

declare(strict_types=1);

namespace App\Services\Invitation;

use App\Models\SectionVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Daftar resmi section & varian yang dikenal engine (dokumen 06).
 * Tema hanya boleh memakai yang terdaftar di sini.
 */
class SectionRegistry
{
    private const CACHE_KEY = 'section_variants';

    private const CACHE_TTL = 3600;

    /** @var Collection<string, SectionVariant>|null */
    private ?Collection $variants = null;

    /** @return Collection<string, SectionVariant> */
    public function all(): Collection
    {
        if ($this->variants !== null) {
            return $this->variants;
        }

        /*
         * Yang disimpan di cache adalah baris mentah, bukan objek model.
         * Menyerialkan model Eloquent ke cache rapuh: pada driver database /
         * file, pembacaan ulang bisa menghasilkan __PHP_Incomplete_Class.
         * Hidrasi dari array jauh lebih murah daripada query ulang.
         */
        /** @var array<int, array<string, mixed>> $rows */
        $rows = Cache::remember(
            self::CACHE_KEY,
            self::CACHE_TTL,
            fn (): array => SectionVariant::query()->get()->map->getAttributes()->all(),
        );

        return $this->variants = SectionVariant::hydrate($rows)
            ->keyBy(fn (SectionVariant $v) => "{$v->section_key}.{$v->variant_key}");
    }

    public function find(string $sectionKey, string $variantKey): ?SectionVariant
    {
        return $this->all()->get("{$sectionKey}.{$variantKey}");
    }

    /** @return Collection<int, SectionVariant> */
    public function forSection(string $sectionKey): Collection
    {
        return $this->all()->where('section_key', $sectionKey)->values();
    }

    /** Section melayang (bottomnav, music) dan lapisan (particles) tidak punya urutan. */
    public function isFloating(SectionVariant $variant): bool
    {
        return (bool) data_get($variant->supports, 'floating', false);
    }

    /**
     * Jenis acara yang didukung; null berarti semua.
     *
     * @return array<int, string>|null
     */
    public function eventTypes(SectionVariant $variant): ?array
    {
        $types = data_get($variant->supports, 'event_types');

        return is_array($types) ? $types : null;
    }

    /** @return array<int, string> */
    public function requirements(SectionVariant $variant): array
    {
        $requires = data_get($variant->supports, 'requires', []);

        return is_array($requires) ? $requires : [];
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->variants = null;
    }
}
