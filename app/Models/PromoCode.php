<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PromoType;
use Database\Factories\PromoCodeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property PromoType $type
 * @property int $value
 * @property int|null $quota
 * @property int $used_count
 * @property Carbon|null $valid_until
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Order> $orders
 * @property-read int|null $orders_count
 *
 * @method static \Database\Factories\PromoCodeFactory factory($count = null, $state = [])
 * @method static Builder<static>|PromoCode newModelQuery()
 * @method static Builder<static>|PromoCode newQuery()
 * @method static Builder<static>|PromoCode query()
 * @method static Builder<static>|PromoCode usable()
 * @method static Builder<static>|PromoCode whereCode($value)
 * @method static Builder<static>|PromoCode whereCreatedAt($value)
 * @method static Builder<static>|PromoCode whereId($value)
 * @method static Builder<static>|PromoCode whereIsActive($value)
 * @method static Builder<static>|PromoCode whereQuota($value)
 * @method static Builder<static>|PromoCode whereType($value)
 * @method static Builder<static>|PromoCode whereUpdatedAt($value)
 * @method static Builder<static>|PromoCode whereUsedCount($value)
 * @method static Builder<static>|PromoCode whereValidUntil($value)
 * @method static Builder<static>|PromoCode whereValue($value)
 *
 * @mixin \Eloquent
 */
class PromoCode extends Model
{
    /** @use HasFactory<PromoCodeFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'type',
        'value',
        'quota',
        'used_count',
        'valid_until',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => PromoType::class,
            'value' => 'integer',
            'valid_until' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @param Builder<static> $query */
    public function scopeUsable(Builder $query): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('valid_until')->orWhere('valid_until', '>', now()))
            ->where(fn (Builder $q) => $q->whereNull('quota')->orWhereColumn('used_count', '<', 'quota'));
    }

    public function isUsable(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->valid_until !== null && $this->valid_until->isPast()) {
            return false;
        }

        return $this->quota === null || $this->used_count < $this->quota;
    }

    public function discountFor(int $amount): int
    {
        return $this->type->discountFor($amount, $this->value);
    }
}
