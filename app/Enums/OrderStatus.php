<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Status pesanan. Transisi yang sah didefinisikan di sini dan ditegakkan
 * oleh App\Services\Order\OrderStateMachine (dokumen 08 §1).
 */
enum OrderStatus: string
{
    case Inquiry = 'inquiry';
    case Paid = 'paid';
    case WaitingData = 'waiting_data';
    case DataReceived = 'data_received';
    case InProgress = 'in_progress';
    case InReview = 'in_review';
    case Approved = 'approved';
    case Published = 'published';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Inquiry => 'Pesanan masuk',
            self::Paid => 'Pembayaran diterima',
            self::WaitingData => 'Menunggu data',
            self::DataReceived => 'Data diterima',
            self::InProgress => 'Sedang dikerjakan',
            self::InReview => 'Menunggu persetujuan',
            self::Approved => 'Disetujui',
            self::Published => 'Sudah terbit',
            self::Expired => 'Masa aktif berakhir',
            self::Cancelled => 'Dibatalkan',
            self::Archived => 'Diarsipkan',
        };
    }

    /** Keterangan yang ditampilkan ke customer di /cek-pesanan (dokumen 18 §4). */
    public function clientNote(): string
    {
        return match ($this) {
            self::Inquiry => 'Kami akan menghubungi Anda lewat WhatsApp',
            self::Paid => 'Tautan pengisian data sedang kami siapkan',
            self::WaitingData => 'Silakan lengkapi data undangan',
            self::DataReceived => 'Pesanan Anda masuk antrean pengerjaan',
            self::InProgress => 'Tim sedang menyusun undangan Anda',
            self::InReview => 'Silakan cek dan setujui undangan Anda',
            self::Approved => 'Undangan akan segera diterbitkan',
            self::Published => 'Undangan aktif dan siap dibagikan',
            self::Expired => 'Hubungi kami untuk perpanjangan',
            self::Cancelled => 'Pesanan dibatalkan',
            self::Archived => 'Pesanan selesai dan diarsipkan',
        };
    }

    /** @return array<int, self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Inquiry => [self::Paid, self::Cancelled],
            self::Paid => [self::WaitingData, self::Cancelled],
            self::WaitingData => [self::DataReceived, self::InProgress, self::Cancelled],
            self::DataReceived => [self::InProgress],
            self::InProgress => [self::InReview],
            self::InReview => [self::InProgress, self::Approved],
            self::Approved => [self::Published],
            self::Published => [self::Expired, self::Archived],
            self::Expired => [self::Published, self::Archived],
            self::Cancelled => [self::Archived],
            self::Archived => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), strict: true);
    }

    /** Status yang masih dianggap pekerjaan berjalan. */
    public function isActive(): bool
    {
        return ! in_array($this, [self::Expired, self::Cancelled, self::Archived], strict: true);
    }

    public function color(): string
    {
        return match ($this) {
            self::Inquiry => 'info',
            self::Paid, self::Approved => 'success',
            self::WaitingData => 'warning',
            self::DataReceived => 'sage',
            self::InProgress => 'sage-dark',
            self::InReview => 'gold',
            self::Published => 'sage-darkest',
            self::Expired, self::Archived => 'neutral',
            self::Cancelled => 'danger',
        };
    }
}
