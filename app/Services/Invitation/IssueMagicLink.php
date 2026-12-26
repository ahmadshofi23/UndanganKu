<?php

declare(strict_types=1);

namespace App\Services\Invitation;

use App\Enums\MagicLinkType;
use App\Models\Invitation;
use App\Models\InvitationLink;
use Illuminate\Support\Facades\DB;

class IssueMagicLink
{
    /**
     * Terbitkan tautan baru untuk satu undangan dan satu keperluan.
     *
     * Tautan lama yang sejenis dicabut lebih dulu: kalau customer sempat
     * meneruskan tautan lamanya ke orang lain, menerbitkan yang baru harus
     * mematikan yang lama, bukan menambah pintu masuk kedua.
     */
    public function handle(Invitation $invitation, MagicLinkType $type, ?int $ttlDays = null): InvitationLink
    {
        return DB::transaction(function () use ($invitation, $type, $ttlDays): InvitationLink {
            $invitation->links()
                ->where('type', $type)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            return $invitation->links()->create([
                'type' => $type,
                'token' => InvitationLink::generateToken(),
                'expires_at' => now()->addDays($ttlDays ?? $type->defaultTtlDays()),
            ]);
        });
    }

    /** Tautan yang masih bisa dipakai, atau terbitkan baru bila tidak ada. */
    public function current(Invitation $invitation, MagicLinkType $type): InvitationLink
    {
        $existing = $invitation->links()
            ->where('type', $type)
            ->usable()
            ->latest('id')
            ->first();

        return $existing ?? $this->handle($invitation, $type);
    }
}
