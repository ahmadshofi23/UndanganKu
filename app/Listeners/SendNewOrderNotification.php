<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Mail\AdminOrderNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

/**
 * Memberi tahu admin bahwa ada pesanan baru.
 *
 * Sampai sekarang pemberitahuannya adalah pesan WhatsApp yang dibawa
 * pelanggan sendiri. Itu berarti pesanan yang formulirnya terkirim tapi
 * WhatsApp-nya tidak jadi dikirim — ditutup, berubah pikiran sejenak,
 * aplikasinya tidak terpasang — tidak terlihat oleh siapa pun sampai ada
 * yang kebetulan membuka papan kanban.
 *
 * Karena itu surat ini dikirim dari pembuatan pesanan, bukan dari alur
 * WhatsApp: yang menentukan adalah formulir yang masuk.
 */
class SendNewOrderNotification implements ShouldQueue
{
    public function handle(OrderPlaced $event): void
    {
        $recipient = config('undanganku.admin_email');

        if (! is_string($recipient) || $recipient === '') {
            return;
        }

        Mail::to($recipient)->send(new AdminOrderNotification(
            $event->order,
            'new_order',
            [],
            /*
             * Catatan peristiwa pertama sudah merangkum apa yang diisi
             * pelanggan di formulir — nama panggilan mempelai, jenis
             * acara, dan catatan bebasnya. Tidak perlu disusun ulang.
             */
            $event->event->note,
        ));
    }
}
