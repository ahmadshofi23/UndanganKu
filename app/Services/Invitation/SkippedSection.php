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
            /*
             * Bukan sesuatu yang bisa diperbaiki admin dengan melengkapi
             * data, jadi dikatakan sebagai urusan paket — bukan sebagai
             * section yang rusak.
             */
            'package_locked' => "Section '{$this->key}' tidak termasuk paket pesanan ini.",
            'missing_data' => "Section '{$this->key}' belum tampil karena data belum lengkap: ".implode(', ', $this->missing).'.',
            /*
             * Bukan cacat data. Syarat ini soal siapa yang membuka halaman,
             * dan pratinjau tidak dibuka tamu mana pun — melaporkannya
             * sebagai "data belum lengkap" menyuruh admin memperbaiki
             * sesuatu yang sebenarnya sudah benar.
             */
            'needs_guest' => "Section '{$this->key}' hanya tampil untuk tamu terdaftar, "
                .'jadi tidak muncul di pratinjau.',
            default => "Section '{$this->key}' dilewati.",
        };
    }
}
