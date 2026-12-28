<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Order\RecordPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentRecordController extends Controller
{
    public function __invoke(Request $request, Order $order, RecordPayment $recorder): RedirectResponse
    {
        $this->authorize('recordPayment', $order);

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'method' => ['required', 'string', 'max:40'],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:500'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'paid_at.before_or_equal' => 'Tanggal pembayaran tidak bisa di masa depan.',
        ]);

        $recorder->handle(
            $order,
            [
                'amount' => (int) $validated['amount'],
                'method' => (string) $validated['method'],
                'paid_at' => (string) $validated['paid_at'],
                'note' => $validated['note'] ?? null,
            ],
            $request->user(),
            $request->file('proof'),
        );

        return back()->with('success', 'Pembayaran dicatat.');
    }
}
