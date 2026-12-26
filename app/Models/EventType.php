<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\EventTypeFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $key
 * @property string $name
 * @property array<array-key, mixed> $field_schema
 * @property array<array-key, mixed> $sample_data
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Invitation> $invitations
 * @property-read int|null $invitations_count
 *
 * @method static \Database\Factories\EventTypeFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventType newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventType newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventType query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventType whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventType whereFieldSchema($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventType whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventType whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventType whereKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventType whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventType whereSampleData($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventType whereSortOrder($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EventType whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class EventType extends Model
{
    /** @use HasFactory<EventTypeFactory> */
    use HasFactory;

    protected $fillable = [
        'key',
        'name',
        'field_schema',
        'sample_data',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'field_schema' => 'array',
            'sample_data' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<Invitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /**
     * Peran orang yang didukung jenis acara ini.
     *
     * @return array<int, array<string, mixed>>
     */
    public function personSlots(): array
    {
        return $this->field_schema['persons'] ?? [];
    }

    /** @return array<int, array<string, mixed>> */
    public function eventSlots(): array
    {
        return $this->field_schema['events'] ?? [];
    }
}
