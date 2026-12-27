<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu email yang sudah dikirim ke customer.
 *
 * @property int $id
 * @property int $order_id
 * @property string $key
 * @property string $email
 * @property int|null $sent_by
 * @property Carbon $sent_at
 * @property-read Order $order
 * @property-read User|null $sender
 *
 * @mixin \Eloquent
 */
class OrderEmail extends Model
{
    protected $fillable = [
        'order_id',
        'key',
        'email',
        'sent_by',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
