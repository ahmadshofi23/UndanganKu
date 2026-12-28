<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequireTwoFactor;
use App\Http\Middleware\ResolveMagicLink;
use App\Http\Middleware\RestrictCustomDomain;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        /*
         * Hanya grup web. Halaman undangan dirender Blade penuh (dokumen 02),
         * jadi middleware ini tidak menyentuhnya.
         */
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        /*
         * Didahulukan: domain kustom tidak boleh menyajikan apa pun
         * selain undangannya, dan penolakan itu harus terjadi sebelum
         * middleware lain sempat bekerja di host milik orang lain.
         */
        $middleware->web(prepend: [
            RestrictCustomDomain::class,
        ]);

        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'magic' => ResolveMagicLink::class,
            '2fa' => RequireTwoFactor::class,
        ]);

        // Tamu yang belum login diarahkan ke halaman login admin.
        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
