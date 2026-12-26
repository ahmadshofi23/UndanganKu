<?php

declare(strict_types=1);

namespace App\Services\Invitation;

/**
 * Section yang diaktifkan tema tapi tidak bisa dirender. Engine melewatinya
 * diam-diam (dokumen 06), sementara editor admin menampilkannya sebagai
 * peringatan "Section X belum tampil karena ...".
 */
final readonly class SkippedSection
{
    /** @param array<int, string> $missing */
    public function __construct(
        public string $key,
        public string $variant,
        public string $reason,
        public array $missing = [],
    ) {}

    public function message(): string
    {
        return match ($this->reason) {
            'variant_not_found' => "Varian '{$this->variant}' tidak terdaftar di registry.",
            'variant_inactive' => "Varian '{$this->variant}' belum aktif pada fase ini.",
            'view_missing' => "Varian '{$this->variant}' belum punya partial Blade.",
            'event_type_unsupported' => "Section '{$this->key}' tidak didukung jenis acara ini.",
            'missing_data' => "Section '{$this->key}' belum tampil karena data belum lengkap: ".implode(', ', $this->missing).'.',
            default => "Section '{$this->key}' dilewati.",
        };
    }
}
