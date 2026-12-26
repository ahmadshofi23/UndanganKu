<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\MagicLinkType;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\Order;
use App\Services\Invitation\IssueMagicLink;
use App\Services\Order\TransitionOrderStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class OrderStatusController extends Controller
{
    public function __invoke(
        Request $request,
        Order $order,
        TransitionOrderStatus $transition,
        IssueMagicLink $links,
    ): RedirectResponse {
        $this->authorize('transition', $order);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $target = OrderStatus::from($validated['status']);

        // Membatalkan menutup pesanan dan selalu butuh alasan tertulis
        // (dokumen 09 §3).
        if ($target === OrderStatus::Cancelled) {
            $this->authorize('cancel', $order);

            $request->validate(['note' => ['required', 'string', 'min:3', 'max:1000']], [
                'note.required' => 'Alasan pembatalan wajib diisi.',
            ]);

            $order->forceFill(['cancelled_reason' => $validated['note']])->save();
        }

        if ($target === OrderStatus::Published) {
            $this->authorize('publish', $order->invitation ?? new Invitation);
        }

        try {
            $transition->handle($order, $target, $request->user(), $validated['note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = "Status dipindah ke {$target->label()}.";

        /*
         * Minta review berarti customer harus bisa membukanya. Menerbitkan
         * tautannya di sini, bukan menunggu admin ingat menekan tombol
         * terpisah, menghilangkan satu langkah yang mudah terlupa dan
         * menghentikan seluruh alur kalau terlewat (dokumen 08 §4).
         */
        if ($target === OrderStatus::InReview && $order->invitation !== null) {
            $links->current($order->invitation, MagicLinkType::Review);
            $message .= ' Tautan review untuk customer sudah siap dibagikan.';
        }

        return back()->with('success', $message);
    }
}
