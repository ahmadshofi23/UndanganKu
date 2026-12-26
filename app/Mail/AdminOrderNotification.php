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
 * Satu mailable untuk seluruh pemberitahuan admin.
 *
 * Isinya cuma berbeda pada judul dan beberapa baris, jadi satu kelas dengan
 * kunci bahasa lebih mudah dirawat daripada enam kelas yang nyaris identik.
 * Pesan untuk customer tidak ikut ke sini karena bentuknya berbeda dan
 * kanal utamanya WhatsApp.
 */
class AdminOrderNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param  array<string, string>  $extra */
    public function __construct(
        public readonly Order $order,
        public readonly string $key,
        public readonly array $extra = [],
        public readonly ?string $body = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __("notifications.email.{$this->key}.subject", $this->replacements()),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: null,
            view: 'mail.admin-order',
            with: [
                'heading' => __("notifications.email.{$this->key}.heading"),
                'code' => $this->order->code,
                'order' => $this->order,
                'body' => $this->body,
                'actionUrl' => route('admin.orders.show', $this->order),
                'actionLabel' => 'Buka pesanan di dashboard',
            ],
        );
    }

    /** @return array<string, string> */
    private function replacements(): array
    {
        return [
            'code' => $this->order->code,
            'couple' => $this->order->invitation?->persons->pluck('nickname')->filter()->implode(' & ')
                ?: $this->order->client->name,
            ...$this->extra,
        ];
    }
}
