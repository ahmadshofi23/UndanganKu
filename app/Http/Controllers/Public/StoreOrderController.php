<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Services\Order\CreateOrder;
use App\Services\Order\WhatsAppMessage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class StoreOrderController extends Controller
{
    public function __invoke(
        StoreOrderRequest $request,
        CreateOrder $createOrder,
        WhatsAppMessage $whatsapp,
    ): Response {
        $order = $createOrder->handle($request->orderData());

        session()->flash('order_code', $order->code);

        /*
         * Pelanggan dikirim ke WhatsApp dengan data pesanan sudah terlampir.
         * Belum ada notifikasi otomatis ke admin (dokumen 13, Fase 2.6) —
         * pesan inilah pemberitahuannya untuk sekarang.
         *
         * Inertia::location(), bukan redirect()->away(): formulirnya dikirim
         * lewat XHR, dan XHR tidak bisa mengikuti pengalihan lintas-origin.
         * Dengan away() peramban hanya diam dan mencatat galat CORS —
         * pesanannya masuk, tapi pelanggan tidak pernah sampai ke WhatsApp.
         * location() membalas 409 + X-Inertia-Location supaya klien
         * berpindah halaman sungguhan; untuk permintaan biasa (tanpa JS)
         * ia tetap mengembalikan 302 seperti semula.
         */
        return Inertia::location($whatsapp->linkForOrder($order, $request->input('notes')));
    }
}
