<?php

declare(strict_types=1);

namespace App\Services\Notification;

use App\Mail\CustomerOrderMail;
use App\Models\Order;
use App\Models\OrderEmail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * Mengirim pesan customer lewat email, dan mencatat bahwa ia terkirim.
 *
 * Dikirim admin, bukan otomatis saat status berubah. Alasannya bukan
 * keterbatasan teknis seperti pada WhatsApp, melainkan pilihan:
 *
 * 1. Kanal utamanya tetap WhatsApp. Kirim otomatis berarti customer
 *    menerima hal yang sama dua kali, dan admin kehilangan kendali
 *    kapan masing-masing dikirim.
 * 2. Tautan portal adalah tautan pembawa — siapa pun yang memegangnya
 *    bisa mengubah undangan. Alamat email yang salah ketik saat pesanan
 *    masuk akan menyerahkannya diam-diam. Admin yang menekan kirim
 *    berarti ada manusia yang melihat alamatnya lebih dulu.
 */
class CustomerEmail
{
    public function __construct(
        private readonly CustomerMessages $messages,
    ) {}

    /** Kunci pesan yang punya versi email. */
    public const KEYS = ['paid', 'intake_reminder', 'review_ready', 'published'];

    public function sendable(Order $order, string $key): bool
    {
        return in_array($key, self::KEYS, true)
            && filled($order->client->email)
            && $this->messages->actionUrl($order, $key) !== null;
    }

    /**
     * Catatan terakhir per kunci, supaya admin tahu apa yang sudah dikirim.
     *
     * @return array<string, array{at: string, email: string}>
     */
    public function history(Order $order): array
    {
        return OrderEmail::where('order_id', $order->id)
            ->orderByDesc('sent_at')
            ->get()
            ->groupBy('key')
            ->map(fn ($group) => [
                'at' => $group->first()->sent_at->toIso8601String(),
                'email' => $group->first()->email,
            ])
            ->all();
    }

    public function send(Order $order, string $key, ?User $actor = null): ?OrderEmail
    {
        if (! $this->sendable($order, $key)) {
            return null;
        }

        /** @var array<string, string> $replacements */
        $replacements = $this->messages->replacements($order, $key);
        /** @var string $actionUrl */
        $actionUrl = $this->messages->actionUrl($order, $key);
        /** @var string $email */
        $email = $order->client->email;

        Mail::to($email)->send(
            new CustomerOrderMail($order, $key, $replacements, $actionUrl),
        );

        return OrderEmail::create([
            'order_id' => $order->id,
            'key' => $key,
            'email' => $email,
            'sent_by' => $actor?->id,
            'sent_at' => now(),
        ]);
    }
}
