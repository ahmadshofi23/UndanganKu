<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Invitation\ExtendInvitation;
use App\Services\Order\RecordPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvitationExtensionController extends Controller
{
    public function __invoke(
        Request $request,
        Order $order,
        ExtendInvitation $extender,
        RecordPayment $recorder,
    ): RedirectResponse {
        $invitation = $order->invitation;

        if ($invitation === null) {
            return back()->withErrors([
                'days' => 'Pesanan ini belum punya undangan untuk diperpanjang.',
            ]);
        }

        $this->authorize('extend', $invitation);

        $validated = $request->validate([
            // 3650 hari ≈ sepuluh tahun: cukup longgar untuk paket apa
            // pun, cukup ketat untuk menangkap salah ketik nol.
            'days' => ['required', 'integer', 'min:1', 'max:3650'],
            'note' => ['nullable', 'string', 'max:500'],

            /*
             * Pembayaran opsional: perpanjangan karena itikad baik —
             * permintaan maaf atas gangguan, misalnya — tetap harus
             * tercatat sebagai perpanjangan walau tidak ada uang masuk.
             */
            'amount' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'method' => ['nullable', 'required_with:amount', 'string', 'max:40'],
            'paid_at' => ['nullable', 'required_with:amount', 'date', 'before_or_equal:today'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'paid_at.before_or_equal' => 'Tanggal pembayaran tidak bisa di masa depan.',
            'method.required_with' => 'Pilih metode pembayarannya.',
            'paid_at.required_with' => 'Isi tanggal pembayarannya.',
        ]);

        /*
         * Satu transaksi: catatan bayar tanpa perpanjangan berarti
         * pelanggan membayar dan undangannya tetap mati, dan perpanjangan
         * tanpa catatan bayar menghapus jejak uangnya.
         */
        DB::transaction(function () use ($request, $order, $invitation, $validated, $extender, $recorder): void {
            $payment = isset($validated['amount'])
                ? $recorder->handle($order, [
                    'amount' => (int) $validated['amount'],
                    'method' => (string) $validated['method'],
                    'paid_at' => (string) $validated['paid_at'],
                    'note' => 'Perpanjangan '.$validated['days'].' hari',
                ], $request->user(), $request->file('proof'))
                : null;

            $extender->handle(
                $invitation,
                (int) $validated['days'],
                $request->user(),
                $payment,
                $validated['note'] ?? null,
            );
        });

        return back()->with('success', 'Masa aktif diperpanjang '.$validated['days'].' hari.');
    }
}
