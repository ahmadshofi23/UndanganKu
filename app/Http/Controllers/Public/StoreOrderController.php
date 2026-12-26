<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Services\Order\CreateOrder;
use App\Services\Order\WhatsAppMessage;
use Illuminate\Http\RedirectResponse;

class StoreOrderController extends Controller
{
    public function __invoke(
        StoreOrderRequest $request,
        CreateOrder $createOrder,
        WhatsAppMessage $whatsapp,
    ): RedirectResponse {
        $order = $createOrder->handle($request->orderData());

        /*
         * Pelanggan dikirim ke WhatsApp dengan data pesanan sudah terlampir.
         * Belum ada notifikasi otomatis ke admin (dokumen 13, Fase 2.6) —
         * pesan inilah pemberitahuannya untuk sekarang.
         *
         * away() dipakai karena tujuannya di luar aplikasi; redirect()->to()
         * akan ditolak sebagai host asing.
         */
        return redirect()
            ->away($whatsapp->linkForOrder($order, $request->input('notes')))
            ->with('order_code', $order->code);
    }
}
