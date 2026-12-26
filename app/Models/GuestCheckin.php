<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\GuestCheckinFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $guest_id
 * @property Carbon $checked_in_at
 * @property string|null $checked_in_by
 * @property int $headcount
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Guest $guest
 *
 * @method static \Database\Factories\GuestCheckinFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCheckin newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCheckin newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCheckin query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCheckin whereCheckedInAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCheckin whereCheckedInBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCheckin whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCheckin whereGuestId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCheckin whereHeadcount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCheckin whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCheckin whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class GuestCheckin extends Model
{
    /** @use HasFactory<GuestCheckinFactory> */
    use HasFactory;

    protected $fillable = [
        'guest_id',
        'checked_in_at',
        'checked_in_by',
        'headcount',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'headcount' => 'integer',
        ];
    }

    /** @return BelongsTo<Guest, $this> */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }
}
