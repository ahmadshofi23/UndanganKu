<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Models\Order;

/**
 * Sisa jatah revisi sebuah pesanan.
 *
 * Dipisah dari controller karena dua pihak membacanya dengan aturan berbeda:
 * customer ditolak begitu jatahnya habis, sementara admin tetap boleh
 * melanjutkan dan kelebihannya dicatat sebagai bahan negosiasi
 * (dokumen 08 §2).
 */
class RevisionQuota
{
    public function limit(Order $order): int
    {
        return $order->package->max_revisions;
    }

    public function used(Order $order): int
    {
        return $order->revisions_used;
    }

    public function remaining(Order $order): int
    {
        return max(0, $this->limit($order) - $this->used($order));
    }

    public function isExhausted(Order $order): bool
    {
        return $this->remaining($order) === 0;
    }

    /** Kalimat untuk customer; selalu menyebut angkanya, bukan sekadar "habis". */
    public function message(Order $order): string
    {
        $remaining = $this->remaining($order);

        return $remaining === 0
            ? "Jatah revisi paket {$order->package->name} sudah terpakai semua "
                ."({$this->used($order)} dari {$this->limit($order)}). "
                .'Hubungi kami lewat WhatsApp untuk membahas revisi tambahan.'
            : "Sisa jatah revisi Anda {$remaining} dari {$this->limit($order)}.";
    }
}
