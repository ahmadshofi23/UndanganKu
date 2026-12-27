<?php

declare(strict_types=1);

namespace App\Services\Checkin;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Sesi petugas penerima tamu.
 *
 * Disimpan di sesi Laravel, bukan token di localStorage: ponsel petugas
 * sering dipinjam-pinjamkan antar sesama petugas di meja yang sama, dan
 * sesi yang ikut mati saat peramban ditutup lebih tepat daripada token
 * yang menetap sampai seseorang ingat menghapusnya.
 */
class UsherSession
{
    /**
     * Berapa lama sesi bertahan setelah PIN dimasukkan.
     *
     * Satu acara berlangsung beberapa jam; dua belas jam memberi ruang
     * untuk akad pagi sampai resepsi malam tanpa memaksa petugas masuk
     * ulang. Lebih lama dari itu berarti ponsel yang tertinggal di taksi
     * masih bisa membuka daftar tamu besok paginya.
     */
    private const LIFETIME_HOURS = 12;

    public function start(Request $request, Order $order, string $name): void
    {
        $request->session()->put($this->key($order), [
            'name' => $name,
            'started_at' => now()->toIso8601String(),
            'expires_at' => now()->addHours(self::LIFETIME_HOURS)->toIso8601String(),
        ]);
    }

    /** @return array{name: string, started_at: string, expires_at: string}|null */
    public function get(Request $request, Order $order): ?array
    {
        /** @var array{name: string, started_at: string, expires_at: string}|null $data */
        $data = $request->session()->get($this->key($order));

        if ($data === null) {
            return null;
        }

        if (Carbon::parse($data['expires_at'])->isPast()) {
            $this->end($request, $order);

            return null;
        }

        return $data;
    }

    public function end(Request $request, Order $order): void
    {
        $request->session()->forget($this->key($order));
    }

    public function startedAt(Request $request, Order $order): ?Carbon
    {
        $data = $this->get($request, $order);

        return $data === null ? null : Carbon::parse($data['started_at']);
    }

    /*
     * Dikunci ke satu pesanan. Petugas yang memegang PIN satu acara tidak
     * boleh ikut membuka daftar tamu acara lain di ponsel yang sama.
     */
    private function key(Order $order): string
    {
        return "scan.{$order->id}";
    }
}
