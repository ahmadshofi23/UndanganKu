<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Auth\TwoFactor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menahan sesi yang belum melewati faktor kedua (dokumen 12 §6).
 *
 * Peran `admin` wajib memakainya; yang belum memasang diarahkan ke halaman
 * pemasangan alih-alih ditolak, karena mewajibkan sesuatu yang tidak bisa
 * dipasang hanya akan membuat admin terkunci dari dashboardnya sendiri.
 */
class RequireTwoFactor
{
    public function __construct(
        private readonly TwoFactor $twoFactor,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        /*
         * Jalan pintas pengembangan: TWO_FACTOR_REQUIRED=false melewatkan
         * faktor kedua tanpa menghapus rahasia yang sudah terpasang, jadi
         * menyalakannya lagi tidak perlu memindai QR ulang. Produksi tidak
         * ikut: sebuah baris env yang terbawa ke sana tidak boleh membuka
         * dashboard.
         */
        if (! config('undanganku.two_factor_required') && ! app()->isProduction()) {
            return $next($request);
        }

        if (! $this->twoFactor->isEnabled($user)) {
            return $user->isAdmin()
                ? redirect()->route('two-factor.setup')
                : $next($request);
        }

        if ($request->session()->get('two_factor_passed') === true) {
            return $next($request);
        }

        return redirect()->route('two-factor.challenge');
    }
}
