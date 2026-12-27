<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Checkin\CheckinPin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * PIN petugas penerima tamu, dibuat dari halaman pesanan (dokumen 04 §6).
 */
class CheckinPinController extends Controller
{
    public function __construct(
        private readonly CheckinPin $pin,
    ) {}

    public function store(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);

        if (! (bool) data_get($order->package->features, 'qr_checkin', false)) {
            return back()->with('error', 'Paket pesanan ini tidak memuat check-in QR.');
        }

        $pin = $this->pin->generate($order);

        /*
         * PIN baru mengeluarkan petugas yang sedang berjaga? Tidak: sesi
         * mereka sudah terbentuk dan tidak memeriksa PIN lagi. Yang
         * berubah hanya PIN untuk petugas berikutnya yang mau masuk.
         */
        return back()->with('success', "PIN check-in baru: {$pin}");
    }

    public function destroy(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);

        $this->pin->clear($order);

        return back()->with('success', 'PIN check-in dimatikan.');
    }
}
