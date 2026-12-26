<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\InvitationStatus;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Services\Admin\PreReviewChecklist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvitationStatusController extends Controller
{
    public function __invoke(Request $request, Invitation $invitation, PreReviewChecklist $checklist): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['in_review', 'published'])],
        ]);

        $target = InvitationStatus::from($validated['status']);

        $target === InvitationStatus::Published
            ? $this->authorize('publish', $invitation)
            : $this->authorize('update', $invitation);

        /*
         * Checklist memblokir di sini, bukan di editor: admin boleh
         * menyimpan draf setengah jadi sepanjang hari, tapi tidak boleh
         * mengirimkannya ke customer atau menerbitkannya.
         */
        if ($blockers = $checklist->blockers($invitation)) {
            return back()->withErrors([
                'status' => 'Masih ada yang perlu dilengkapi: '.implode(', ', $blockers).'.',
            ]);
        }

        $attributes = ['status' => $target];

        if ($target === InvitationStatus::Published && $invitation->published_at === null) {
            $attributes['published_at'] = now();
            $attributes['expires_at'] = now()->addDays(
                $invitation->order?->package->duration_days
                    ?? (int) config('undanganku.default_duration_days'),
            );
        }

        $invitation->forceFill($attributes)->save();

        return back()->with('success', $target === InvitationStatus::Published
            ? 'Undangan diterbitkan.'
            : 'Undangan dikirim untuk direview customer.');
    }
}
