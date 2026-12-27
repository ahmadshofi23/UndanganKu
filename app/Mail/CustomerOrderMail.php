<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Pesan untuk customer, dikirim lewat email.
 *
 * Kanal utamanya tetap WhatsApp; email adalah cadangan untuk customer yang
 * nomornya susah dihubungi, dan arsip yang bisa dicari customer sendiri
 * berbulan-bulan kemudian ketika tautannya sudah tenggelam di chat.
 *
 * Satu kelas untuk semua kunci pesan, seperti AdminOrderNotification:
 * isinya hanya berbeda pada judul, badan, dan satu tombol.
 */
class CustomerOrderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param  array<string, string>  $replacements */
    public function __construct(
        public readonly Order $order,
        public readonly string $key,
        public readonly array $replacements,
        public readonly string $actionUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __("notifications.customer_email.{$this->key}.subject", $this->replacements),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.customer-order',
            with: [
                'heading' => __("notifications.customer_email.{$this->key}.heading", $this->replacements),
                'body' => __("notifications.customer_email.{$this->key}.body", $this->replacements),
                'code' => $this->order->code,
                'actionUrl' => $this->actionUrl,
                'actionLabel' => __("notifications.customer_email.{$this->key}.action"),
            ],
        );
    }
}
