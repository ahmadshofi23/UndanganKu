<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GiftType;
use Database\Factories\InvitationGiftFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $invitation_id
 * @property GiftType $type
 * @property string|null $provider
 * @property string|null $account_number
 * @property string|null $account_name
 * @property int|null $qr_media_id
 * @property string|null $address
 * @property string|null $note
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Invitation|null $invitation
 * @property-read InvitationMedia|null $qr
 *
 * @method static \Database\Factories\InvitationGiftFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationGift newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationGift newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationGift query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationGift whereAccountName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationGift whereAccountNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationGift whereAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationGift whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationGift whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationGift whereInvitationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationGift whereNote($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationGift whereProvider($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationGift whereQrMediaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationGift whereSortOrder($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationGift whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationGift whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class InvitationGift extends Model
{
    /** @use HasFactory<InvitationGiftFactory> */
    use HasFactory;

    protected $fillable = [
        'invitation_id',
        'type',
        'provider',
        'account_number',
        'account_name',
        'qr_media_id',
        'address',
        'note',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => GiftType::class,
        ];
    }

    /** @return BelongsTo<Invitation, $this> */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    /** @return BelongsTo<InvitationMedia, $this> */
    public function qr(): BelongsTo
    {
        return $this->belongsTo(InvitationMedia::class, 'qr_media_id');
    }
}
