<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Order;
use App\Models\OrderEvent;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dipicu sekali, saat pesanan baru masuk dari form etalase.
 *
 * Terpisah dari OrderStatusChanged karena pesanan baru bukan perpindahan:
 * tidak ada status sebelumnya, dan penerimanya berbeda — ini satu-satunya
 * pemberitahuan yang muncul tanpa ada seorang pun di tim yang memicunya.
 *
 * Dipicu setelah transaksi selesai, bukan di dalamnya: pendengarnya
 * berjalan di antrean, dan baris pesanannya harus sudah terlihat oleh
 * koneksi lain sebelum pekerja membacanya.
 */
class OrderPlaced
{
    use Dispatchable;

    public function __construct(
        public readonly Order $order,
        public readonly OrderEvent $event,
    ) {}
}
