<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Models\Order;
use RuntimeException;

/**
 * Membuat kode pesanan `UK-XXXXX`.
 *
 * Hurufnya sengaja tanpa I, O, 0, dan 1: kode ini dibacakan lewat telepon
 * dan diketik ulang pelanggan, dan keempat karakter itulah yang paling
 * sering tertukar.
 */
class OrderCodeGenerator
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const LENGTH = 5;

    private const MAX_ATTEMPTS = 20;

    public function generate(): string
    {
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $code = 'UK-'.$this->random();

            if (! Order::where('code', $code)->exists()) {
                return $code;
            }
        }

        /*
         * 32^5 = 33 juta kemungkinan. Gagal 20 kali berturut-turut berarti
         * ada yang salah secara mendasar, bukan sekadar sial — lebih baik
         * meledak daripada menulis kode yang bentrok.
         */
        throw new RuntimeException('Tidak dapat membuat kode pesanan yang unik.');
    }

    private function random(): string
    {
        $code = '';

        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $code;
    }
}
