<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\Order;
use App\Services\Checkin\CheckinDesk;
use App\Services\Checkin\CheckinPin;
use App\Services\Checkin\UsherSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Halaman pemindai check-in untuk petugas penerima tamu (dokumen 04 §6).
 *
 * Blade, bukan Inertia, dan bundelnya sendiri. Halaman ini harus tetap
 * bekerja di gedung resepsi yang sinyalnya hilang timbul, jadi ia tidak
 * boleh bergantung pada permintaan ke server untuk berpindah layar.
 */
class ScannerController extends Controller
{
    public function __construct(
        private readonly CheckinPin $pin,
        private readonly UsherSession $session,
        private readonly CheckinDesk $desk,
    ) {}

    public function show(Request $request, Order $order): View
    {
        $invitation = $this->invitation($order);
        $usher = $this->session->get($request, $order);

        return view('checkin.scanner', [
            'order' => $order,
            'invitation' => $invitation,
            'usher' => $usher,
            // Daftar tamu hanya dikirim kepada petugas yang sudah masuk.
            'roster' => $usher === null ? null : $this->desk->roster($invitation),
            'coupleLabel' => $this->coupleLabel($invitation),
        ]);
    }

    public function auth(Request $request, Order $order): RedirectResponse
    {
        $this->invitation($order);

        $validated = $request->validate([
            'pin' => ['required', 'string', 'size:6'],
            'name' => ['required', 'string', 'min:2', 'max:80'],
        ], [], [
            'pin' => 'PIN',
            'name' => 'nama petugas',
        ]);

        if (! $this->pin->verify($order, $validated['pin'])) {
            /*
             * Satu pesan untuk PIN salah dan PIN belum dibuat. Petugas
             * tidak bisa berbuat apa-apa dengan perbedaannya, dan
             * membedakannya memberi tahu penebak bahwa ia sedang menebak
             * acara yang PIN-nya memang ada.
             */
            throw ValidationException::withMessages([
                'pin' => 'PIN tidak cocok. Minta PIN terbaru ke admin.',
            ]);
        }

        $request->session()->regenerate();
        $this->session->start($request, $order, $validated['name']);

        return redirect()->route('scan.show', $order);
    }

    public function logout(Request $request, Order $order): RedirectResponse
    {
        $this->session->end($request, $order);

        return redirect()->route('scan.show', $order);
    }

    public function checkin(Request $request, Order $order): JsonResponse
    {
        $invitation = $this->invitation($order);
        $usher = $this->session->get($request, $order);

        if ($usher === null) {
            return response()->json(['message' => 'Sesi petugas sudah berakhir.'], 401);
        }

        $validated = $request->validate([
            'token' => ['required', 'string', 'max:40'],
            'headcount' => ['required', 'integer', 'min:1', 'max:20'],
            'at' => ['nullable', 'date'],
        ]);

        $guest = $invitation->guests()->where('token', $validated['token'])->first();

        if ($guest === null) {
            return response()->json([
                'message' => 'Tamu tidak ditemukan di daftar undangan ini.',
            ], 404);
        }

        $hasil = $this->desk->checkIn(
            guest: $guest->loadMissing('category'),
            headcount: $validated['headcount'],
            by: $usher['name'],
            at: isset($validated['at']) ? Carbon::parse($validated['at']) : null,
            notBefore: $this->session->startedAt($request, $order),
        );

        return response()->json(['data' => [
            'token' => $guest->token,
            'name' => $guest->name,
            'category' => $guest->category?->name,
            'table_number' => $guest->table_number,
            'quota' => $guest->quota,
            'is_vip' => $guest->is_vip,
            'note' => $guest->note,
            'already_checked_in' => $hasil['already'],
            'checked_in_at' => $hasil['checkin']->checked_in_at->toIso8601String(),
            'checked_in_by' => $hasil['checkin']->checked_in_by,
            'headcount' => $hasil['checkin']->headcount,
        ]]);
    }

    public function recap(Request $request, Order $order): JsonResponse
    {
        $invitation = $this->invitation($order);

        if ($this->session->get($request, $order) === null) {
            return response()->json(['message' => 'Sesi petugas sudah berakhir.'], 401);
        }

        return response()->json(['data' => $this->desk->recap($invitation)]);
    }

    /**
     * Undangan yang boleh dipindai.
     *
     * Check-in QR adalah fitur paket. Pesanan tanpa undangan, atau yang
     * paketnya tidak memuatnya, tidak punya halaman pemindai sama sekali —
     * 404, bukan 403: tidak ada yang perlu diberitahukan kepada orang yang
     * menebak kode acara.
     */
    private function invitation(Order $order): Invitation
    {
        $invitation = $order->invitation;
        $aktif = (bool) data_get($order->package->features, 'qr_checkin', false);

        abort_if($invitation === null || ! $aktif, 404);

        return $invitation;
    }

    private function coupleLabel(Invitation $invitation): string
    {
        $nicknames = $invitation->persons->pluck('nickname')->filter();

        return $nicknames->isEmpty() ? $invitation->title : $nicknames->implode(' & ');
    }
}
