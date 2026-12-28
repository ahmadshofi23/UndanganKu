<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\InvitationExtensionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $invitation_id
 * @property int|null $payment_record_id
 * @property int $days
 * @property Carbon|null $from_expires_at
 * @property Carbon $to_expires_at
 * @property int|null $extended_by
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Invitation $invitation
 * @property-read PaymentRecord|null $payment
 * @property-read User|null $extender
 *
 * @method static \Database\Factories\InvitationExtensionFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
class InvitationExtension extends Model
{
    /** @use HasFactory<InvitationExtensionFactory> */
    use HasFactory;

    protected $fillable = [
        'invitation_id',
        'payment_record_id',
        'days',
        'from_expires_at',
        'to_expires_at',
        'extended_by',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'days' => 'integer',
            'from_expires_at' => 'datetime',
            'to_expires_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Invitation, $this> */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    /** @return BelongsTo<PaymentRecord, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(PaymentRecord::class, 'payment_record_id');
    }

    /** @return BelongsTo<User, $this> */
    public function extender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'extended_by');
    }
}
