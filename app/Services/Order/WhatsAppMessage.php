<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Models\Order;

/**
 * Menyusun pesan WhatsApp yang dibawa pelanggan ke admin.
 *
 * Pesan ini adalah serah-terima pesanan: belum ada pembayaran di web, jadi
 * seluruh data yang dibutuhkan admin untuk mulai menghubungi harus ada di
 * dalamnya — pelanggan tidak perlu mengetik ulang apa pun.
 */
class WhatsAppMessage
{
    public function forOrder(Order $order, ?string $notes = null): string
    {
        $order->loadMissing(['client', 'package', 'theme']);

        $lines = [
            'Halo, saya ingin memesan undangan digital.',
            '',
            "Kode Pesanan: {$order->code}",
            "Nama: {$order->client->name}",
        ];

        if ($order->theme !== null) {
            $lines[] = "Tema: {$order->theme->name}";
        }

        $lines[] = "Paket: {$order->package->name}";

        if ($order->requested_slug !== null) {
            $lines[] = 'Alamat: '.$this->invitationUrl($order->requested_slug);
        }

        if ($order->event_date !== null) {
            $lines[] = 'Tanggal Acara: '.$order->event_date->translatedFormat('j F Y');
        }

        if (filled($notes)) {
            $lines[] = '';
            $lines[] = "Catatan: {$notes}";
        }

        return implode("\n", $lines);
    }

    public function link(string $text): string
    {
        $admin = preg_replace('/\D+/', '', (string) config('undanganku.whatsapp_admin')) ?? '';

        return "https://wa.me/{$admin}?text=".rawurlencode($text);
    }

    public function linkForOrder(Order $order, ?string $notes = null): string
    {
        return $this->link($this->forOrder($order, $notes));
    }

    private function invitationUrl(string $slug): string
    {
        return rtrim((string) config('app.url'), '/').'/'.$slug;
    }
}
