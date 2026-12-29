<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invitation\CreateInvitationRequest;
use App\Models\Invitation;
use App\Models\Order;
use App\Services\Invitation\CreateInvitationForOrder;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

class InvitationCreateController extends Controller
{
    public function __construct(private readonly CreateInvitationForOrder $pembuat) {}

    public function store(CreateInvitationRequest $request, Order $order): RedirectResponse
    {
        $this->authorize('create', Invitation::class);

        if ($order->invitation_id !== null) {
            return back()->withErrors(['slug' => 'Pesanan ini sudah punya undangan.']);
        }

        try {
            $invitation = $this->pembuat->handle($order, [
                'event_type_id' => (int) $request->validated('event_type_id'),
                'theme_id' => (int) $request->validated('theme_id'),
                'slug' => (string) $request->validated('slug'),
                'title' => $request->validated('title'),
                'party_a_nickname' => $request->validated('party_a_nickname'),
                'party_b_nickname' => $request->validated('party_b_nickname'),
            ], $request->user());
        } catch (RuntimeException $e) {
            /*
             * Penolakan service adalah aturan bisnis yang sudah berbahasa
             * manusia (tier tema, tema tanpa versi terbit), bukan galat
             * teknis — tampilkan apa adanya di formulirnya.
             */
            return back()->withErrors(['slug' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.invitations.edit', $invitation)
            ->with('success', "Undangan /{$invitation->slug} dibuat sebagai draf.");
    }
}
