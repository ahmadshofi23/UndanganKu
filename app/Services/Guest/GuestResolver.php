<?php

declare(strict_types=1);

namespace App\Services\Guest;

use App\Models\Guest;
use App\Models\Invitation;

class GuestResolver
{
    public function __construct(
        private readonly GuestNameSanitizer $sanitizer,
    ) {}

    /**
     * Urutan: kosong -> "Tamu Undangan"; cocok token -> tamu terdaftar;
     * selain itu -> nama mentah yang disanitasi.
     */
    public function resolve(Invitation $invitation, ?string $to): GuestResolution
    {
        $fallback = __('invitation.default_guest');
        $value = trim((string) $to);

        if ($value === '') {
            return GuestResolution::anonymous($fallback);
        }

        $guest = $this->findByToken($invitation, $value);

        if ($guest !== null) {
            return new GuestResolution(
                guest: $guest,
                displayName: $guest->name,
                isRegistered: true,
                rawToken: $value,
            );
        }

        $name = $this->sanitizer->sanitize($value);

        return new GuestResolution(
            guest: null,
            displayName: $name ?? $fallback,
            isRegistered: false,
        );
    }

    private function findByToken(Invitation $invitation, string $token): ?Guest
    {
        // Token selalu 10 karakter base62; hemat satu query untuk nama biasa.
        if (mb_strlen($token) !== 10 || preg_match('/^[A-Za-z0-9]+$/', $token) !== 1) {
            return null;
        }

        return Guest::query()
            ->where('invitation_id', $invitation->id)
            ->where('token', $token)
            ->first();
    }
}
