<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Prop yang tersedia di semua halaman etalase dan dashboard.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),

            // Nomor admin dipakai tombol WhatsApp di hampir setiap halaman.
            'whatsapp' => config('undanganku.whatsapp_admin'),

            'auth' => [
                'user' => fn () => $request->user() === null ? null : [
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'role' => $request->user()->role->value,
                    'is_admin' => $request->user()->isAdmin(),
                ],
            ],

            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'order_code' => fn () => $request->session()->get('order_code'),
            ],
        ];
    }
}
