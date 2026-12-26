<?php

declare(strict_types=1);

namespace App\Events;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderEvent;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dipicu setiap kali status pesanan berpindah.
 *
 * Notifikasi tidak dikirim langsung dari TransitionOrderStatus supaya
 * layanan itu tetap bisa dipakai tanpa menyalakan surat — termasuk di
 * migrasi data dan perintah pemeliharaan.
 */
class OrderStatusChanged
{
    use Dispatchable;

    public function __construct(
        public readonly Order $order,
        public readonly ?OrderStatus $from,
        public readonly OrderStatus $to,
        public readonly OrderEvent $event,
    ) {}
}
