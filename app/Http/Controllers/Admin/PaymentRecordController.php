<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentRecordController extends Controller
{
    public function __invoke(Request $request, Order $order): RedirectResponse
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

        /*
         * Bukti transfer memuat nama dan nomor rekening pelanggan, jadi
         * disimpan di disk privat — bukan storage/app/public yang bisa
         * dibuka siapa saja yang menebak pathnya.
         */
        $proofPath = $request->hasFile('proof')
            ? $request->file('proof')->store("bukti/{$order->id}", 'local')
            : null;

        $order->payments()->create([
            'amount' => $validated['amount'],
            'method' => $validated['method'],
            'paid_at' => $validated['paid_at'],
            'proof_path' => $proofPath,
            'recorded_by' => $request->user()->id,
            'note' => $validated['note'] ?? null,
        ]);

        return back()->with('success', 'Pembayaran dicatat.');
    }
}
