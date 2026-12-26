<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\MagicLinkType;
use App\Http\Controllers\Controller;
use App\Models\InvitationLink;
use App\Models\Order;
use App\Services\Invitation\IssueMagicLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MagicLinkController extends Controller
{
    public function __construct(
        private readonly IssueMagicLink $issuer,
    ) {}

    public function store(Request $request, Order $order): RedirectResponse
    {
        $invitation = $order->invitation;

        abort_if($invitation === null, 404, 'Pesanan ini belum punya undangan.');
        $this->authorize('update', $invitation);

        $validated = $request->validate([
            'type' => ['required', Rule::enum(MagicLinkType::class)],
        ]);

        $type = MagicLinkType::from($validated['type']);
        $link = $this->issuer->handle($invitation, $type);

        return back()->with('success', sprintf(
            'Tautan %s dibuat, berlaku sampai %s. Tautan lama yang sejenis otomatis dinonaktifkan.',
            mb_strtolower($type->label()),
            $link->expires_at->translatedFormat('j F Y'),
        ));
    }

    public function destroy(Order $order, InvitationLink $link): RedirectResponse
    {
        $invitation = $order->invitation;

        abort_if($invitation === null, 404);
        abort_unless($link->invitation_id === $invitation->id, 404);
        $this->authorize('update', $invitation);

        $link->revoke();

        return back()->with('success', 'Tautan dinonaktifkan. Berlaku seketika.');
    }
}
