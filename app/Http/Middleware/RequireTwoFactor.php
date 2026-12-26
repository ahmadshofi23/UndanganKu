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
