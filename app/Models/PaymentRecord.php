<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PaymentRecordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property int $amount
 * @property string $method
 * @property Carbon $paid_at
 * @property string|null $proof_path
 * @property int|null $recorded_by
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Order $order
 * @property-read User|null $recorder
 *
 * @method static \Database\Factories\PaymentRecordFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentRecord newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentRecord newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentRecord query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentRecord whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentRecord whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentRecord whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentRecord whereMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentRecord whereNote($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentRecord whereOrderId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentRecord wherePaidAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentRecord whereProofPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentRecord whereRecordedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentRecord whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class PaymentRecord extends Model
{
    /** @use HasFactory<PaymentRecordFactory> */
    use HasFactory;

    protected $fillable = [
        'order_id',
        'amount',
        'method',
        'paid_at',
        'proof_path',
        'recorded_by',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
