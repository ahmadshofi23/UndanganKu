<?php

declare(strict_types=1);

namespace App\Services\Invitation;

use App\Enums\InvitationStatus;
use App\Models\Invitation;

/**
 * Hasil pencarian slug. Tidak pernah 404 mentah: setiap kondisi punya
 * halamannya sendiri (dokumen 04 §3).
 */
enum InvitationAccess: string
{
    case Ok = 'ok';
    case NotFound = 'not_found';
    case Gone = 'gone';
}

final readonly class InvitationLookup
{
    public function __construct(
        public InvitationAccess $access,
        public ?Invitation $invitation = null,
    ) {}

    public function ok(): bool
    {
        return $this->access === InvitationAccess::Ok;
    }
}

class InvitationLocator
{
    /**
     * @param  bool  $previewAllowed  true bila pengunjung membawa token review yang sah
     */
    public function find(string $slug, bool $previewAllowed = false): InvitationLookup
    {
        $invitation = Invitation::query()->bySlug($slug)->first();

        if ($invitation === null) {
            return new InvitationLookup(InvitationAccess::NotFound);
        }

        // Draf tidak boleh membocorkan keberadaannya
        if (in_array($invitation->status, [
            InvitationStatus::Draft,
            InvitationStatus::InProgress,
            InvitationStatus::Approved,
        ], strict: true) && ! $previewAllowed) {
            return new InvitationLookup(InvitationAccess::NotFound);
        }

        if ($invitation->status === InvitationStatus::InReview && ! $previewAllowed) {
            return new InvitationLookup(InvitationAccess::NotFound);
        }

        if ($invitation->status->isGone() || $invitation->isExpired()) {
            return new InvitationLookup(InvitationAccess::Gone, $invitation);
        }

        return new InvitationLookup(InvitationAccess::Ok, $invitation);
    }
}
