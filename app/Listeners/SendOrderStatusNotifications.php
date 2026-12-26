<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Mail\AdminOrderNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

/**
 * Memberi tahu admin saat pesanan bergerak ke tahap yang butuh tindakannya.
 *
 * Hanya perpindahan yang menuntut langkah berikutnya dari admin yang
 * dikirim. Mengirim surat untuk setiap perpindahan akan membuat kotak masuk
 * penuh pemberitahuan atas tindakan admin sendiri, dan yang penting akan
 * tenggelam (dokumen 13 §1).
 */
class SendOrderStatusNotifications implements ShouldQueue
{
    public function handle(OrderStatusChanged $event): void
    {
        $recipient = config('undanganku.admin_email');

        if (! is_string($recipient) || $recipient === '') {
            return;
        }

        [$key, $body, $extra] = match ($event->to) {
            OrderStatus::DataReceived => [
                'data_received',
                'Customer sudah mengirim datanya lewat portal. Undangan siap mulai disusun.',
                [],
            ],
            OrderStatus::Approved => [
                'approved',
                'Customer menyetujui undangannya. Tinggal diterbitkan.',
                [],
            ],
            OrderStatus::InProgress => $this->revision($event),
            default => [null, null, []],
        };

        if ($key === null) {
            return;
        }

        Mail::to($recipient)->send(
            new AdminOrderNotification($event->order, $key, $extra, $body),
        );
    }

    /**
     * Kembali ke pengerjaan hanya menarik kalau penyebabnya catatan revisi
     * dari customer; admin yang memindahkannya sendiri sudah tahu.
     *
     * @return array{0: string|null, 1: string|null, 2: array<string, string>}
     */
    private function revision(OrderStatusChanged $event): array
    {
        $items = $event->event->meta['revisions'] ?? null;

        if (! is_array($items) || $items === []) {
            return [null, null, []];
        }

        $lines = [];

        foreach ($items as $item) {
            if (is_array($item) && isset($item['label'], $item['note'])) {
                $lines[] = '• '.$item['label'].' — '.$item['note'];
            }
        }

        return [
            'revision_requested',
            "Customer menitipkan catatan berikut:\n\n".implode("\n", $lines),
            ['count' => (string) count($lines)],
        ];
    }
}
