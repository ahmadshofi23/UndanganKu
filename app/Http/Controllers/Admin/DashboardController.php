<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\InvitationStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\InvitationMedia;
use App\Models\Order;
use App\Models\PaymentRecord;
use App\Models\Rsvp;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => $this->stats(),
            'upcoming' => $this->upcoming(),
            'needsAction' => $this->needsAction(),
        ]);
    }

    /** @return array<string, mixed> */
    private function stats(): array
    {
        return [
            'new_orders' => Order::where('status', OrderStatus::Inquiry)
                ->where('created_at', '>=', now()->subDays(7))->count(),

            'to_work_on' => Order::whereIn('status', [OrderStatus::DataReceived, OrderStatus::InProgress])->count(),

            'awaiting_review' => Order::where('status', OrderStatus::InReview)->count(),

            'revenue_this_month' => (int) PaymentRecord::whereBetween(
                'paid_at',
                [now()->startOfMonth(), now()->endOfMonth()],
            )->sum('amount'),
        ];
    }

    /**
     * Acara terdekat adalah deadline yang sebenarnya, bukan tanggal pesanan.
     * Panel ini yang paling sering dipakai (dokumen 09 §1).
     *
     * @return array<int, array<string, mixed>>
     */
    private function upcoming(): array
    {
        return Order::query()
            ->with(['client', 'invitation'])
            ->whereNotNull('event_date')
            ->whereBetween('event_date', [now()->toDateString(), now()->addDays(30)->toDateString()])
            ->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Archived])
            ->orderBy('event_date')
            ->get()
            ->map(fn (Order $order) => [
                'code' => $order->code,
                'client' => $order->client->name,
                'event_date' => $order->event_date?->toDateString(),
                'days_left' => $order->daysToEvent(),
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                // Penanda merah: acaranya dekat tapi undangannya belum terbit.
                'at_risk' => $order->status !== OrderStatus::Published,
                'url' => route('admin.orders.show', $order),
            ])
            ->all();
    }

    /** @return array<string, mixed> */
    private function needsAction(): array
    {
        return [
            'stale_waiting_data' => Order::with('client')
                ->where('status', OrderStatus::WaitingData)
                ->where('updated_at', '<', now()->subDays(7))
                ->get()
                ->map(fn (Order $order) => [
                    'code' => $order->code,
                    'client' => $order->client->name,
                    'days' => (int) $order->updated_at?->diffInDays(now()),
                    'url' => route('admin.orders.show', $order),
                ])->all(),

            'expiring_soon' => Invitation::with('client')
                ->where('status', InvitationStatus::Published)
                ->whereNotNull('expires_at')
                ->whereBetween('expires_at', [now(), now()->addDays(14)])
                ->get()
                ->map(fn (Invitation $invitation) => [
                    'slug' => $invitation->slug,
                    'title' => $invitation->title,
                    'expires_at' => $invitation->expires_at?->toDateString(),
                    'url' => route('admin.invitations.edit', $invitation),
                ])->all(),

            'wishes_pending' => Rsvp::where('is_approved', false)->whereNotNull('message')->count(),

            // Media gagal diproses akan membuat srcset kosong dan foto
            // disajikan pada ukuran aslinya.
            'media_unprocessed' => InvitationMedia::unprocessed()->count(),
        ];
    }
}
