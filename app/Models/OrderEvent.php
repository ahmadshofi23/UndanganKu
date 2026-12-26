<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ActorType;
use App\Enums\OrderStatus;
use Database\Factories\OrderEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property OrderStatus|null $from_status
 * @property OrderStatus $to_status
 * @property int|null $actor_id
 * @property ActorType $actor_type
 * @property string|null $note
 * @property array<string, mixed>|null $meta
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $actor
 * @property-read Order $order
 *
 * @method static \Database\Factories\OrderEventFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderEvent newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderEvent newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderEvent query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderEvent whereActorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderEvent whereActorType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderEvent whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderEvent whereFromStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderEvent whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderEvent whereNote($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderEvent whereOrderId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderEvent whereToStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderEvent whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class OrderEvent extends Model
{
    /** @use HasFactory<OrderEventFactory> */
    use HasFactory;

    protected $fillable = [
        'order_id',
        'from_status',
        'to_status',
        'actor_id',
        'actor_type',
        'note',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => OrderStatus::class,
            'to_status' => OrderStatus::class,
            'actor_type' => ActorType::class,
            'meta' => 'array',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
