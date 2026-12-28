<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Invitation\CustomDomainResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Domain kustom hanya menyajikan undangannya sendiri.
 *
 * Tanpa ini, domain pelanggan ikut menyajikan seluruh aplikasi:
 * etalase, katalog tema, halaman pesan, dan — yang paling buruk —
 * halaman masuk admin. Cookie sesi admin akan tersebar ke host milik
 * orang lain, dan setiap domain pelanggan menjadi halaman masuk yang
 * terlihat sah untuk memancing kredensial.
 *
 * Yang dibiarkan lewat hanya `/` dan `u/*`: yang kedua adalah endpoint
 * yang dipakai halaman undangan itu sendiri (RSVP, ucapan, hadiah,
 * kalender), dan tanpanya undangan di domain kustom tampil tapi tidak
 * bisa dipakai.
 */
class RestrictCustomDomain
{
    public function handle(Request $request, Closure $next): Response
    {
        $resolver = app(CustomDomainResolver::class);

        if ($resolver->slugFor($request->getHost()) === null) {
            return $next($request);
        }

        if ($request->path() === '/' || $request->is('u/*')) {
            return $next($request);
        }

        abort(404);
    }
}
