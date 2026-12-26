<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationVisit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Pencatatan kunjungan dijalankan di luar siklus render agar halaman undangan
 * tidak melambat (dokumen 04 §3).
 */
class RecordInvitationVisit implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly int $invitationId,
        private readonly ?int $guestId,
        private readonly ?string $referrer,
        private readonly ?string $device,
    ) {}

    public function handle(): void
    {
        InvitationVisit::create([
            'invitation_id' => $this->invitationId,
            'guest_id' => $this->guestId,
            'referrer' => $this->referrer,
            'device' => $this->device,
        ]);

        DB::table('invitations')
            ->where('id', $this->invitationId)
            ->increment('view_count');

        if ($this->guestId === null) {
            return;
        }

        Guest::query()->whereKey($this->guestId)->first()?->recordOpen();
    }

    public function uniqueId(): string
    {
        return "visit:{$this->invitationId}:".($this->guestId ?? 'anon');
    }

    /** Model tidak dipakai langsung, hanya id — aman dari serialisasi besar. */
    public static function for(Invitation $invitation, ?Guest $guest, ?string $referrer, ?string $device): self
    {
        return new self($invitation->id, $guest?->id, $referrer, $device);
    }
}
