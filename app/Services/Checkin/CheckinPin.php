<?php

declare(strict_types=1);

namespace App\Services\Checkin;

use App\Models\Order;

/**
 * PIN petugas penerima tamu (dokumen 04 §6).
 *
 * Enam angka, bukan kata sandi. Yang dijaga adalah daftar tamu satu acara
 * selama beberapa jam, dan yang mengetiknya adalah petugas yang berdiri di
 * pintu masuk sambil memegang ponsel — PIN sepanjang kata sandi akan salah
 * ketik terus dan berakhir ditulis di kertas yang ditempel di meja.
 *
 * Yang membuatnya cukup bukan panjangnya, melainkan pembatasan percobaan
 * di `RateLimiter` ('scan-auth') dan masa berlakunya yang pendek.
 */
class CheckinPin
{
    public function generate(Order $order): string
    {
        $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        /*
         * forceFill, dan kolomnya sengaja tidak fillable: PIN tidak boleh
         * pernah bisa masuk lewat mass assignment dari request mana pun.
         */
        $order->forceFill([
            'checkin_pin' => $pin,
            'checkin_pin_set_at' => now(),
        ])->save();

        return $pin;
    }

    public function verify(Order $order, string $pin): bool
    {
        $stored = $order->checkin_pin;

        if ($stored === null) {
            return false;
        }

        // Perbandingan waktu tetap: ruang PIN kecil, jadi bocornya waktu
        // perbandingan bukan hal yang boleh ditambahkan ke sana.
        return hash_equals($stored, $pin);
    }

    public function clear(Order $order): void
    {
        $order->forceFill([
            'checkin_pin' => null,
            'checkin_pin_set_at' => null,
        ])->save();
    }
}
