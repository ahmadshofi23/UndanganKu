<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Invitation\InvitationAnalytics;
use App\Services\Order\OrderTimeline;
use App\Services\Order\PhoneNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class TrackOrderController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Public/TrackOrder', ['order' => null]);
    }

    public function lookup(
        Request $request,
        OrderTimeline $timeline,
        InvitationAnalytics $analytics,
    ): Response {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:16'],
            'phone' => ['required', 'string', 'max:30'],
        ]);

        $phone = PhoneNormalizer::normalize($validated['phone']);

        $order = $phone === null ? null : Order::query()
            ->whereRaw('upper(code) = ?', [mb_strtoupper(trim($validated['code']))])
            ->whereHas('client', fn ($query) => $query->where('phone', $phone))
            ->with(['package', 'theme', 'invitation'])
            ->first();

        return Inertia::render('Public/TrackOrder', [
            /*
             * Kode dan nomor harus cocok keduanya. Kode saja tidak cukup:
             * kode pesanan pendek dan bisa ditebak, sementara halaman ini
             * memperlihatkan nama dan tanggal acara.
             */
            'order' => $order === null ? null : [
                'code' => $order->code,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'package' => $order->package->name,
                'theme' => $order->theme?->name,
                'event_date' => $order->event_date?->toDateString(),
                'created_at' => $order->created_at?->toDateString(),
                'invitation_url' => $order->invitation?->slug !== null
                    ? url('/'.$order->invitation->slug)
                    : null,

                /*
                 * Sudah disaring di OrderTimeline: catatan admin, payload
                 * revisi dan identitas petugas tidak pernah ikut ke sini.
                 */
                'timeline' => $timeline->forClient($order),

                /*
                 * Hanya setelah terbit. Sebelum itu semua angkanya nol,
                 * dan deretan nol membuat customer mengira ada yang
                 * rusak padahal undangannya memang belum dibagikan.
                 */
                /*
                 * Tautan unduhan dibuat di sini, bukan sebagai rute biasa:
                 * tanda tangannya hanya terbit untuk orang yang baru saja
                 * lolos kode dan nomor, dan mati dalam dua jam.
                 */
                /*
                 * Masa aktif ditunjukkan sebelum habis, bukan sesudah.
                 * Halaman 410 sudah mengajak menghubungi WhatsApp, tapi
                 * saat itu tamu sudah telanjur menemuinya — dan itu yang
                 * paling mahal bagi customer.
                 */
                'expires_at' => $order->invitation?->expires_at?->toIso8601String(),
                'expires_in_days' => $order->invitation?->expiresInDays(),
                'expired' => (bool) $order->invitation?->isExpired(),

                'wish_book_url' => $order->invitation?->published_at === null
                    ? null
                    : URL::temporarySignedRoute(
                        'order.track.wish-book',
                        now()->addHours(2),
                        ['order' => $order->code],
                    ),

                'analytics' => $order->invitation?->published_at === null
                    ? null
                    : [
                        'summary' => $analytics->summary($order->invitation),
                        'daily' => $analytics->daily($order->invitation),
                    ],
            ],
            'notFound' => $order === null,
            'submitted' => ['code' => $validated['code']],
        ]);
    }
}
