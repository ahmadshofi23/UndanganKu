<?php

declare(strict_types=1);

namespace App\Services\Notification;

use App\Enums\IntakeStep;
use App\Enums\MagicLinkType;
use App\Enums\OrderStatus;
use App\Models\Invitation;
use App\Models\Order;
use App\Services\Invitation\IssueMagicLink;
use App\Services\Order\RevisionQuota;
use App\Services\Order\WhatsAppMessage;
use App\Services\Portal\IntakeWizard;

/**
 * Pesan WhatsApp siap kirim untuk customer.
 *
 * Sistem hanya menyiapkan teks dan tautannya; admin yang menekan kirim.
 * Tanpa WhatsApp Business API tidak ada pengiriman otomatis, dan menjanjikan
 * sebaliknya akan membuat admin mengira pesan sudah sampai padahal belum
 * (dokumen 13 §1).
 */
class CustomerMessages
{
    public function __construct(
        private readonly WhatsAppMessage $whatsapp,
        private readonly IssueMagicLink $links,
        private readonly RevisionQuota $quota,
        private readonly IntakeWizard $wizard,
    ) {}

    /**
     * Pesan yang masuk akal dikirim pada status pesanan saat ini.
     *
     * Hanya yang relevan yang ditawarkan: daftar penuh berisi pesan untuk
     * tahap yang sudah lewat hanya mengundang salah kirim.
     *
     * @return array<int, array{key: string, label: string, text: string, url: string}>
     */
    public function for(Order $order): array
    {
        $keys = match ($order->status) {
            OrderStatus::Paid => ['paid'],
            OrderStatus::WaitingData => ['paid', 'intake_reminder'],
            OrderStatus::InReview => ['review_ready'],
            OrderStatus::Published => ['published'],
            default => [],
        };

        return array_values(array_filter(array_map(
            fn (string $key) => $this->build($order, $key),
            $keys,
        )));
    }

    /** @return array{key: string, label: string, text: string, url: string}|null */
    public function build(Order $order, string $key): ?array
    {
        $replacements = $this->replacements($order, $key);

        if ($replacements === null) {
            return null;
        }

        $text = trim(__("notifications.whatsapp.{$key}", $replacements));

        return [
            'key' => $key,
            'label' => __("notifications.labels.{$key}"),
            'text' => $text,
            'url' => $this->customerLink($order, $text),
        ];
    }

    /**
     * Tautan ke nomor customer, bukan ke nomor admin.
     *
     * WhatsAppMessage::link() menuju admin karena dipakai customer di
     * etalase; di sini arahnya terbalik.
     */
    private function customerLink(Order $order, string $text): string
    {
        $phone = preg_replace('/\D+/', '', $order->client->phone) ?? '';

        // Nomor Indonesia yang ditulis "08..." harus jadi "628..." agar
        // wa.me mengenalinya.
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        }

        return $phone === ''
            ? $this->whatsapp->link($text)
            : "https://wa.me/{$phone}?text=".rawurlencode($text);
    }

    /**
     * Tautan utama yang dituju pesan ini.
     *
     * Di WhatsApp tautannya ikut di dalam teks; di email ia jadi tombol,
     * jadi perlu diambil tersendiri. Kuncinya diambil dari replacements
     * yang sama supaya WhatsApp dan email tidak pernah menunjuk ke tempat
     * yang berbeda.
     */
    public function actionUrl(Order $order, string $key): ?string
    {
        $replacements = $this->replacements($order, $key);

        if ($replacements === null) {
            return null;
        }

        $field = match ($key) {
            'paid', 'intake_reminder' => 'intake_url',
            'review_ready' => 'review_url',
            'published' => 'invitation_url',
            default => null,
        };

        return $field === null ? null : ($replacements[$field] ?? null);
    }

    /** @return array<string, string>|null */
    public function replacements(Order $order, string $key): ?array
    {
        $invitation = $order->invitation;
        $base = [
            'code' => $order->code,
            'client_name' => $order->client->name,
            'couple' => $this->couple($order),
            'package' => $order->package->name,
        ];

        return match ($key) {
            'paid', 'intake_reminder' => $invitation === null ? null : [
                ...$base,
                ...$this->intakeFields($order),
            ],

            'review_ready' => $invitation === null ? null : [
                ...$base,
                'review_url' => $this->links->current($invitation, MagicLinkType::Review)->url(),
                'revisions_left' => (string) $this->quota->remaining($order),
                'revisions_quota' => (string) $this->quota->limit($order),
            ],

            'published' => $invitation === null ? null : [
                ...$base,
                'invitation_url' => route('invitation.show', ['slug' => $invitation->slug]),
                'expires_at' => $invitation->expires_at?->translatedFormat('j F Y') ?? 'pemberitahuan berikutnya',
            ],

            default => null,
        };
    }

    /** @return array<string, string> */
    private function intakeFields(Order $order): array
    {
        /** @var Invitation $invitation */
        $invitation = $order->invitation;

        $link = $this->links->current($invitation, MagicLinkType::DataIntake);
        $done = $this->wizard->completeness($invitation);
        $missing = collect(IntakeStep::ordered())
            ->reject(fn (IntakeStep $step) => $done[$step->value])
            ->map(fn (IntakeStep $step) => strtolower($step->label()))
            ->implode(', ');

        $days = $order->daysToEvent();

        return [
            'intake_url' => $link->url(),
            'expires_at' => $link->expires_at->translatedFormat('j F Y'),
            'completed' => (string) collect($done)->filter()->count(),
            'total' => (string) count(IntakeStep::cases()),
            'missing_steps' => $missing === '' ? 'tidak ada, semuanya sudah terisi' : $missing,
            'days_to_event' => $days === null ? 'beberapa' : (string) max(0, $days),
        ];
    }

    private function couple(Order $order): string
    {
        $nicknames = $order->invitation?->persons->pluck('nickname')->filter();

        return $nicknames === null || $nicknames->isEmpty()
            ? $order->client->name
            : $nicknames->implode(' & ');
    }
}
