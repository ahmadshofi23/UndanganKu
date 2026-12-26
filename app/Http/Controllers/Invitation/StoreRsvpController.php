<?php

declare(strict_types=1);

namespace App\Http\Controllers\Invitation;

use App\Enums\Attendance;
use App\Http\Controllers\Controller;
use App\Http\Requests\Invitation\StoreRsvpRequest;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\Rsvp;
use App\Services\Guest\GuestNameSanitizer;
use App\Services\Invitation\InvitationLocator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StoreRsvpController extends Controller
{
    public function __construct(
        private readonly InvitationLocator $locator,
        private readonly GuestNameSanitizer $sanitizer,
    ) {}

    public function __invoke(StoreRsvpRequest $request, string $slug): JsonResponse
    {
        $lookup = $this->locator->find($slug);

        if (! $lookup->ok()) {
            return response()->json(['message' => 'Undangan tidak ditemukan.'], 404);
        }

        $invitation = $lookup->invitation;

        if (! $invitation->rsvpEnabled()) {
            return response()->json(['message' => __('invitation.rsvp.closed')], 422);
        }

        $guest = $this->resolveGuest($invitation, $request->string('guest_token')->toString());
        $attendance = $request->enum('attendance', Attendance::class);
        $autoApprove = (bool) $invitation->setting('wishes_auto_approve', true);

        $payload = [
            'name' => $this->sanitizer->sanitize($request->string('name')->toString()) ?? 'Tamu',
            'attendance' => $attendance,
            'headcount' => $attendance === Attendance::Tidak ? 0 : (int) $request->integer('headcount', 1),
            'message' => $request->string('message')->toString() ?: null,
            'is_approved' => $autoApprove,
            'ip_hash' => Rsvp::hashIp($request->ip()),
            'user_agent_hash' => Rsvp::hashIp($request->userAgent()),
        ];

        // Tamu terdaftar hanya boleh punya satu baris: kirim ulang = perbarui
        $rsvp = DB::transaction(function () use ($invitation, $guest, $payload): Rsvp {
            if ($guest !== null) {
                return Rsvp::updateOrCreate(
                    ['invitation_id' => $invitation->id, 'guest_id' => $guest->id],
                    $payload,
                );
            }

            return Rsvp::create([...$payload, 'invitation_id' => $invitation->id]);
        });

        $invitation->refreshRsvpCounters();

        return response()->json([
            'data' => [
                'id' => $rsvp->id,
                'name' => $rsvp->name,
                'attendance' => $rsvp->attendance?->value,
                'attendance_label' => $rsvp->attendance?->label(),
                'message' => $rsvp->message,
                'created_at' => $rsvp->created_at?->toIso8601String(),
                'is_approved' => $rsvp->is_approved,
            ],
            'message' => $rsvp->is_approved
                ? __('invitation.rsvp.success')
                : __('invitation.rsvp.pending'),
        ], 201);
    }

    private function resolveGuest(Invitation $invitation, string $token): ?Guest
    {
        if ($token === '') {
            return null;
        }

        return $invitation->guests()->where('token', $token)->first();
    }
}
