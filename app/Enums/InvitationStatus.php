<?php

declare(strict_types=1);

namespace App\Enums;

enum InvitationStatus: string
{
    case Draft = 'draft';
    case InProgress = 'in_progress';
    case InReview = 'in_review';
    case Approved = 'approved';
    case Published = 'published';
    case Expired = 'expired';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::InProgress => 'Sedang dikerjakan',
            self::InReview => 'Menunggu persetujuan',
            self::Approved => 'Disetujui',
            self::Published => 'Terbit',
            self::Expired => 'Masa aktif berakhir',
            self::Archived => 'Diarsipkan',
        };
    }

    /** Hanya undangan terbit yang boleh tampil ke tamu (dokumen 04 §3). */
    public function isPubliclyVisible(): bool
    {
        return $this === self::Published;
    }

    /**
     * Status yang harus dijawab 410, bukan 404 — undangan pernah ada tapi
     * sudah tidak berlaku.
     */
    public function isGone(): bool
    {
        return in_array($this, [self::Expired, self::Archived], strict: true);
    }
}
