<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\MagicLinkType;
use App\Enums\OrderStatus;
use App\Enums\ThemeStatus;
use App\Http\Controllers\Controller;
use App\Models\EventType;
use App\Models\Invitation;
use App\Models\InvitationLink;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\PaymentRecord;
use App\Models\Theme;
use App\Services\Notification\CustomerEmail;
use App\Services\Notification\CustomerMessages;
use App\Services\Order\PhoneNormalizer;
use App\Services\Order\WhatsAppMessage;
use Inertia\Inertia;
use Inertia\Response;

class OrderDetailController extends Controller
{
    public function __invoke(
        Order $order,
        WhatsAppMessage $whatsapp,
        CustomerMessages $messages,
        CustomerEmail $email,
    ): Response {
        $this->authorize('view', $order);

        $order->load([
            'client', 'package', 'theme', 'promoCode', 'invitation',
            'payments.recorder', 'events.actor',
            'invitation.extensions.extender', 'invitation.domain',
        ]);

        return Inertia::render('Admin/Orders/Detail', [
            'order' => $this->summary($order, $whatsapp, $messages, $email),
            'timeline' => $this->timeline($order),
            'payments' => $this->payments($order),
            'extensions' => $this->extensions($order),
            'domain' => $this->domain($order),
            'invitationDraft' => $this->invitationDraft($order),
            'warnings' => $this->warnings($order),
            'can' => [
                'transition' => request()->user()?->can('transition', $order),
                'recordPayment' => request()->user()?->can('recordPayment', $order),
                'manageDomain' => $order->invitation !== null
                    && (bool) request()->user()?->can('manageDomain', $order->invitation),
                'extend' => $order->invitation !== null
                    && (bool) request()->user()?->can('extend', $order->invitation),
                'cancel' => request()->user()?->can('cancel', $order),
                'createInvitation' => $order->invitation === null
                    && (bool) request()->user()?->can('create', Invitation::class),
            ],
        ]);
    }

    /**
     * Bekal formulir pembuatan undangan: pilihan yang sah, sudah terisi
     * dari apa yang pelanggan jawab di formulir pemesanan.
     *
     * Hanya tema bertema versi terbit yang ditawarkan — tema draf tidak
     * bisa dipakukan ke undangan mana pun — dan hanya yang dijangkau
     * paketnya, karena pelanggan membayar untuk tingkat tertentu.
     *
     * @return array<string, mixed>|null
     */
    private function invitationDraft(Order $order): ?array
    {
        if ($order->invitation !== null) {
            return null;
        }

        $themes = Theme::query()
            ->whereHas('versions', fn ($q) => $q->where('status', ThemeStatus::Published))
            ->orderBy('name')
            ->get()
            ->filter(fn (Theme $t): bool => $order->package->allowsTheme($t))
            ->map(fn (Theme $t): array => [
                'id' => $t->id,
                'name' => $t->name,
                'tier' => $t->tier->value,
            ])
            ->values()
            ->all();

        return [
            'event_types' => EventType::query()->orderBy('id')
                ->get()
                ->map(fn (EventType $e): array => ['id' => $e->id, 'name' => $e->name])
                ->all(),
            'themes' => $themes,
            'suggested' => [
                'event_type_id' => $order->event_type_id,
                'theme_id' => $order->theme_id,
                'slug' => $order->requested_slug,
                'party_a_nickname' => $order->party_a_nickname,
                'party_b_nickname' => $order->party_b_nickname,
            ],
        ];
    }

    /** @return array<string, mixed>|null */
    private function domain(Order $order): ?array
    {
        $invitation = $order->invitation;

        // Fitur berbayar: panelnya tidak muncul sama sekali untuk paket
        // yang tidak memuatnya, bukan muncul lalu menolak saat disimpan.
        if ($invitation === null || ! (bool) data_get($order->package->features, 'custom_domain', false)) {
            return null;
        }

        $domain = $invitation->domain;

        return [
            'host' => $domain?->host,
            'verified' => (bool) $domain?->isVerified(),
            'last_checked_at' => $domain?->last_checked_at?->toIso8601String(),

            // Ditampilkan apa adanya supaya admin bisa menyalinnya ke
            // panel DNS pelanggan tanpa mengarang formatnya sendiri.
            'txt_name' => $domain?->txtName(),
            'txt_value' => $domain?->verification_token,

            // Tanpa A record, TXT boleh lolos tapi domainnya tidak
            // pernah sampai ke server ini.
            'server_ip' => (string) config('undanganku.server_ip'),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function extensions(Order $order): array
    {
        $invitation = $order->invitation;

        if ($invitation === null) {
            return [];
        }

        $daftar = [];

        foreach ($invitation->extensions as $extension) {
            $daftar[] = [
                'id' => $extension->id,
                'days' => $extension->days,
                'from' => $extension->from_expires_at?->toIso8601String(),
                'to' => $extension->to_expires_at->toIso8601String(),
                'by' => $extension->extender?->name,
                'note' => $extension->note,
                'at' => $extension->created_at?->toIso8601String(),
            ];
        }

        return $daftar;
    }

    /** @return array<string, mixed> */
    private function summary(
        Order $order,
        WhatsAppMessage $whatsapp,
        CustomerMessages $messages,
        CustomerEmail $email,
    ): array {
        $paid = (int) $order->payments->sum('amount');
        $terkirim = $email->history($order);

        return [
            'id' => $order->id,
            'code' => $order->code,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'status_color' => $order->status->color(),

            // Hanya transisi yang sah ditampilkan; sisanya tidak muncul
            // sama sekali, bukan muncul nonaktif (dokumen 09 §3).
            'allowed' => collect($order->status->allowedTransitions())
                ->map(fn (OrderStatus $s) => ['value' => $s->value, 'label' => $s->label()])->all(),

            'client' => [
                'name' => $order->client->name,
                'phone' => $order->client->phone,
                'phone_display' => PhoneNormalizer::display($order->client->phone),
                'whatsapp_url' => $whatsapp->link("Halo {$order->client->name}, mengenai pesanan {$order->code}."),
                'email' => $order->client->email,
                'instagram' => $order->client->instagram,
            ],

            'package' => $order->package->name,
            'theme' => $order->theme?->name,
            'promo' => $order->promoCode?->code,
            'amount' => $order->amount,
            'discount' => $order->discount,
            'total' => $order->total,
            'paid' => $paid,
            'outstanding' => max(0, $order->total - $paid),

            'event_date' => $order->event_date?->toDateString(),
            'days_left' => $order->daysToEvent(),
            'requested_slug' => $order->requested_slug,
            'revisions_used' => $order->revisions_used,
            'revisions_left' => $order->revisionsLeft(),
            'admin_notes' => $order->admin_notes,

            'invitation' => $order->invitation === null ? null : [
                'slug' => $order->invitation->slug,
                'status' => $order->invitation->status->label(),
                'edit_url' => route('admin.invitations.edit', $order->invitation),
                'public_url' => url('/'.$order->invitation->slug),

                'expires_at' => $order->invitation->expires_at?->toIso8601String(),

                /*
                 * Negatif berarti sudah lewat. Admin perlu melihat
                 * bedanya "tinggal 3 hari" dan "mati 3 hari lalu":
                 * yang kedua berarti tamu sudah menemui halaman 410.
                 */
                'expires_in_days' => $order->invitation->expiresInDays(),
                'expired' => $order->invitation->isExpired(),
                'public_domain_url' => $order->invitation->publicUrl(),
            ],

            'links' => $this->links($order),
            /*
             * Tiap pesan membawa keadaan emailnya: bisa dikirim atau tidak,
             * dan kapan terakhir dikirim. Tanpa yang kedua, admin tidak
             * punya cara membedakan "belum dikirim" dari "sudah dikirim
             * kemarin", dan customer menerima pengingat yang sama tiga kali.
             */
            'messages' => array_map(
                fn (array $message): array => [
                    ...$message,
                    'email_sendable' => $email->sendable($order, $message['key']),
                    'email_sent' => $terkirim[$message['key']] ?? null,
                ],
                $messages->for($order),
            ),

            'customer_email' => $order->client->email,

            'checkin' => $this->checkin($order),
        ];
    }

    /**
     * Panel check-in hari H.
     *
     * PIN ditampilkan apa adanya, bukan disembunyikan setelah dibuat.
     * Admin perlu membacanya lagi untuk petugas kedua yang datang jam
     * berikutnya, dan memaksa membuat PIN baru untuk itu akan
     * mengeluarkan petugas yang sedang berjaga.
     *
     * @return array<string, mixed>|null
     */
    private function checkin(Order $order): ?array
    {
        if (! (bool) data_get($order->package->features, 'qr_checkin', false)) {
            return null;
        }

        if ($order->invitation === null) {
            return null;
        }

        return [
            'pin' => $order->checkin_pin,
            'set_at' => $order->checkin_pin_set_at?->translatedFormat('j M Y, H.i'),
            'url' => route('scan.show', $order),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function timeline(Order $order): array
    {
        return $order->events->sortByDesc('created_at')->values()
            ->map(fn (OrderEvent $event) => [
                'id' => $event->id,
                'from' => $event->from_status?->label(),
                'to' => $event->to_status->label(),
                'actor' => $event->actor->name ?? $event->actor_type->label(),
                'note' => $event->note,
                'revisions' => $this->revisionItems($event),
                'at' => $event->created_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * Catatan revisi yang menyertai sebuah perpindahan status.
     *
     * Disimpan di `meta`, bukan di `note`, supaya linimasa tetap terbaca
     * sebagai kalimat dan daftarnya bisa dirender sebagai checklist kerja.
     *
     * @return array<int, array{section: string, label: string, note: string}>
     */
    private function revisionItems(OrderEvent $event): array
    {
        $items = $event->meta['revisions'] ?? null;

        if (! is_array($items)) {
            return [];
        }

        $rows = [];

        // Isi `meta` datang dari jsonb, jadi bentuknya tidak dijamin oleh
        // apa pun selain kode yang menulisnya. Dibentuk ulang di sini supaya
        // baris lama atau rusak tidak ikut terbawa ke tampilan.
        foreach ($items as $item) {
            if (! is_array($item) || ! isset($item['label'], $item['note'])) {
                continue;
            }

            $rows[] = [
                'section' => (string) ($item['section'] ?? 'lainnya'),
                'label' => (string) $item['label'],
                'note' => (string) $item['note'],
            ];
        }

        return $rows;
    }

    /**
     * Magic link yang masih hidup, per keperluan.
     *
     * Hanya satu per jenis yang ditampilkan: menerbitkan tautan baru mencabut
     * yang lama, jadi daftar panjang tautan mati hanya membingungkan.
     *
     * @return array<string, array<string, mixed>|null>
     */
    private function links(Order $order): array
    {
        $invitation = $order->invitation;

        if ($invitation === null) {
            return ['data_intake' => null, 'review' => null];
        }

        $links = $invitation->links()->usable()->latest('id')->get()->keyBy(
            fn (InvitationLink $link) => $link->type->value,
        );

        return collect(MagicLinkType::cases())
            ->mapWithKeys(function (MagicLinkType $type) use ($order, $links): array {
                $link = $links->get($type->value);

                return [$type->value => $link === null ? null : [
                    'id' => $link->id,
                    'label' => $type->label(),
                    'url' => $link->url(),
                    'expires_at' => $link->expires_at->translatedFormat('j F Y'),
                    'open_count' => $link->open_count,
                    'used_at' => $link->used_at?->translatedFormat('j M Y, H.i'),
                    'revoke_url' => route('admin.orders.links.destroy', [$order, $link]),
                ]];
            })
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function payments(Order $order): array
    {
        return $order->payments->sortByDesc('paid_at')->values()
            ->map(fn (PaymentRecord $payment) => [
                'id' => $payment->id,
                'amount' => $payment->amount,
                'method' => $payment->method,
                'paid_at' => $payment->paid_at->toDateString(),
                'note' => $payment->note,
                'recorded_by' => $payment->recorder?->name,
            ])
            ->all();
    }

    /**
     * Peringatan yang harus terlihat sebelum admin menggulir (dokumen 09 §3).
     *
     * @return array<int, array{tone: string, text: string}>
     */
    private function warnings(Order $order): array
    {
        $warnings = [];
        $days = $order->daysToEvent();

        if ($days !== null && $days < 7 && $order->status !== OrderStatus::Published) {
            $warnings[] = [
                'tone' => 'danger',
                'text' => "Acara tinggal {$days} hari lagi dan undangan belum terbit.",
            ];
        }

        if (! $order->hasRevisionsLeft() && $order->revisions_used > 0) {
            $warnings[] = [
                'tone' => 'warning',
                'text' => "Jatah revisi paket {$order->package->name} sudah terpakai habis.",
            ];
        }

        if ($order->status === OrderStatus::WaitingData
            && $order->updated_at?->lt(now()->subDays(7))) {
            $warnings[] = [
                'tone' => 'warning',
                'text' => 'Sudah lebih dari 7 hari menunggu data dari customer.',
            ];
        }

        return $warnings;
    }
}
