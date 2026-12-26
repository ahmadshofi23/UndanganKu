<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\EventType;
use App\Models\Order;
use App\Models\Package;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class OrderBoardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $this->authorize('viewAny', Order::class);

        $filters = [
            'event_type' => $request->string('event_type')->value() ?: null,
            'package' => $request->string('package')->value() ?: null,
            'urgent' => $request->boolean('urgent'),
            'search' => $request->string('search')->value() ?: null,
        ];

        $orders = Order::query()
            ->with(['client', 'package', 'theme', 'invitation.eventType'])
            ->when($filters['package'], fn (Builder $q, string $v) => $q->whereHas('package', fn ($p) => $p->where('slug', $v)))
            ->when($filters['event_type'], fn (Builder $q, string $v) => $q->whereHas('invitation.eventType', fn ($e) => $e->where('key', $v)))
            ->when($filters['urgent'], fn (Builder $q) => $q->urgent())
            ->when($filters['search'], fn (Builder $q, string $v) => $q->where(function (Builder $query) use ($v): void {
                $query->whereRaw('upper(code) like ?', ['%'.mb_strtoupper($v).'%'])
                    ->orWhereHas('client', fn ($c) => $c->where('name', 'ilike', "%{$v}%")->orWhere('phone', 'like', "%{$v}%"));
            }))
            ->orderByRaw('event_date is null, event_date')
            ->get();

        return Inertia::render('Admin/Orders/Board', [
            'columns' => $this->columns($orders),
            'filters' => $filters,
            'facets' => [
                'event_types' => EventType::orderBy('sort_order')->get()
                    ->map(fn (EventType $t) => ['value' => $t->key, 'label' => $t->name]),
                'packages' => Package::active()->orderBy('sort_order')->get()
                    ->map(fn (Package $p) => ['value' => $p->slug, 'label' => $p->name]),
            ],
        ]);
    }

    /**
     * Satu kolom per status. Kolom final (`archived`) hanya ditampilkan bila
     * ada isinya — kalau tidak, papan jadi penuh kolom kosong.
     *
     * @param  Collection<int, Order>  $orders
     * @return array<int, array<string, mixed>>
     */
    private function columns($orders): array
    {
        return collect(OrderStatus::cases())
            ->map(fn (OrderStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
                'color' => $status->color(),
                'cards' => $orders->where('status', $status)->values()
                    ->map(fn (Order $order) => $this->card($order))->all(),
            ])
            ->reject(fn (array $column) => $column['cards'] === []
                && in_array($column['value'], ['archived', 'cancelled', 'expired'], strict: true))
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private function card(Order $order): array
    {
        $days = $order->daysToEvent();

        return [
            'id' => $order->id,
            'code' => $order->code,
            'client' => $order->client->name,
            'package' => $order->package->name,
            'theme' => $order->theme?->name,
            'event_date' => $order->event_date?->toDateString(),
            'days_left' => $days,
            'revisions_used' => $order->revisions_used,
            'status' => $order->status->value,
            'allowed' => collect($order->status->allowedTransitions())
                ->map(fn (OrderStatus $s) => ['value' => $s->value, 'label' => $s->label()])->all(),
            // Tepi kartu diwarnai berdasar urgensi, bukan status
            // (dokumen 09 §2) — status sudah terwakili oleh kolomnya.
            'urgency' => $this->urgency($order, $days),
            'url' => route('admin.orders.show', $order),
        ];
    }

    private function urgency(Order $order, ?int $days): string
    {
        if ($days === null || $order->status === OrderStatus::Published) {
            return 'normal';
        }

        return match (true) {
            $days < 7 => 'danger',
            $days < 14 => 'warning',
            default => 'normal',
        };
    }
}
