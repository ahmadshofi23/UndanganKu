<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\InvitationVisitFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $invitation_id
 * @property int|null $guest_id
 * @property string|null $referrer
 * @property string|null $device
 * @property Carbon|null $created_at
 * @property-read Guest|null $guest
 * @property-read Invitation|null $invitation
 *
 * @method static \Database\Factories\InvitationVisitFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationVisit newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationVisit newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationVisit query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationVisit whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationVisit whereDevice($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationVisit whereGuestId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationVisit whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationVisit whereInvitationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationVisit whereReferrer($value)
 *
 * @mixin \Eloquent
 */
class InvitationVisit extends Model
{
    /** @use HasFactory<InvitationVisitFactory> */
    use HasFactory;

    /** Hanya created_at; dipangkas job setelah 90 hari (dokumen 12 §10). */
    public const UPDATED_AT = null;

    protected $fillable = [
        'invitation_id',
        'guest_id',
        'referrer',
        'device',
    ];

    /** @return BelongsTo<Invitation, $this> */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    /** @return BelongsTo<Guest, $this> */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }
}
