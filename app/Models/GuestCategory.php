<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\GuestCategoryFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $invitation_id
 * @property string $name
 * @property string|null $color
 * @property string|null $wa_template
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Guest> $guests
 * @property-read int|null $guests_count
 * @property-read Invitation|null $invitation
 *
 * @method static \Database\Factories\GuestCategoryFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCategory newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCategory newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCategory query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCategory whereColor($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCategory whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCategory whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCategory whereInvitationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCategory whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCategory whereSortOrder($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCategory whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GuestCategory whereWaTemplate($value)
 *
 * @mixin \Eloquent
 */
class GuestCategory extends Model
{
    /** @use HasFactory<GuestCategoryFactory> */
    use HasFactory;

    protected $table = 'guest_categories';

    protected $fillable = [
        'invitation_id',
        'name',
        'color',
        'wa_template',
        'sort_order',
    ];

    /** @return BelongsTo<Invitation, $this> */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    /** @return HasMany<Guest, $this> */
    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class, 'category_id');
    }
}
