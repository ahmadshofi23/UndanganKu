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
 * Rekap sehari setelah acara, untuk customer.
 *
 * Berbeda dari CustomerOrderMail yang dikirim admin: ini berjalan sendiri,
 * dan itu disengaja. Isinya tidak memuat tautan pembawa apa pun — hanya
 * angka dan ucapan, menuju halaman undangan yang memang publik. Dan rekap
 * yang baru dikirim seminggu kemudian karena menunggu admin menekan
 * tombol bukan lagi rekap; momennya sudah lewat.
 */
class CustomerEventRecap extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $recap
     * @param  array<string, string>  $replacements
     */
    public function __construct(
        public readonly Order $order,
        public readonly array $recap,
        public readonly array $replacements,
        public readonly string $invitationUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('notifications.customer_email.event_recap.subject', $this->replacements),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.event-recap',
            with: [
                'heading' => __('notifications.customer_email.event_recap.heading', $this->replacements),
                'intro' => __('notifications.customer_email.event_recap.intro', $this->replacements),
                'code' => $this->order->code,
                'recap' => $this->recap,
                'actionUrl' => $this->invitationUrl,
                'actionLabel' => __('notifications.customer_email.event_recap.action'),
            ],
        );
    }
}
