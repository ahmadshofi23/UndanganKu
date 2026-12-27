<?php

declare(strict_types=1);

namespace App\Enums;

enum GuestImportStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Done = 'done';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu giliran',
            self::Processing => 'Sedang diproses',
            self::Done => 'Selesai',
            self::Failed => 'Gagal',
        };
    }

    /** Masih berjalan: halaman perlu menanyakannya lagi sebentar lagi. */
    public function isRunning(): bool
    {
        return $this === self::Pending || $this === self::Processing;
    }
}
