<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Notification\CustomerEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerEmailController extends Controller
{
    public function __construct(
        private readonly CustomerEmail $email,
    ) {}

    public function store(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);

        $validated = $request->validate([
            'key' => ['required', Rule::in(CustomerEmail::KEYS)],
        ]);

        if (! $this->email->sendable($order, $validated['key'])) {
            return back()->with(
                'error',
                blank($order->client->email)
                    ? 'Customer ini belum punya alamat email.'
                    : 'Pesan itu belum bisa dikirim untuk pesanan ini.',
            );
        }

        $sent = $this->email->send($order, $validated['key'], $request->user());

        return back()->with('success', "Email terkirim ke {$sent?->email}.");
    }
}
