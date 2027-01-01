<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ThemeTier;
use Database\Factories\PackageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property int $price
 * @property int $duration_days
 * @property int $max_guests
 * @property int $max_photos
 * @property int $max_revisions
 * @property ThemeTier $theme_tier
 * @property array<array-key, mixed> $features
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Order> $orders
 * @property-read int|null $orders_count
 *
 * @method static Builder<static>|Package active()
 * @method static \Database\Factories\PackageFactory factory($count = null, $state = [])
 * @method static Builder<static>|Package newModelQuery()
 * @method static Builder<static>|Package newQuery()
 * @method static Builder<static>|Package query()
 * @method static Builder<static>|Package whereCreatedAt($value)
 * @method static Builder<static>|Package whereDurationDays($value)
 * @method static Builder<static>|Package whereFeatures($value)
 * @method static Builder<static>|Package whereId($value)
 * @method static Builder<static>|Package whereIsActive($value)
 * @method static Builder<static>|Package whereMaxGuests($value)
 * @method static Builder<static>|Package whereMaxPhotos($value)
 * @method static Builder<static>|Package whereMaxRevisions($value)
 * @method static Builder<static>|Package whereName($value)
 * @method static Builder<static>|Package wherePrice($value)
 * @method static Builder<static>|Package whereSlug($value)
 * @method static Builder<static>|Package whereSortOrder($value)
 * @method static Builder<static>|Package whereThemeTier($value)
 * @method static Builder<static>|Package whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class Package extends Model
{
    /** @use HasFactory<PackageFactory> */
    use HasFactory;

    /**
     * Fitur yang boleh ada di jsonb `features`.
     *
     * Satu-satunya daftar resminya. Kuncinya dibaca oleh hasFeature() dan
     * diterjemahkan lewat `lang/id/package.php`; kunci di luar daftar ini
     * tidak pernah mengunci apa pun, tapi tetap akan tampil di halaman harga
     * — jadi admin tidak boleh bisa mengarangnya lewat form.
     *
     * @var list<string>
     */
    public const FEATURE_KEYS = [
        'qr_checkin',
        'custom_music',
        'video',
        'custom_domain',
        'remove_watermark',
        'guest_tracking',
    ];

    protected $fillable = [
        'name',
        'slug',
        'price',
        'duration_days',
        'max_guests',
        'max_photos',
        'max_revisions',
        'theme_tier',
        'features',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'features' => 'array',
            'theme_tier' => ThemeTier::class,
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @param Builder<static> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function hasFeature(string $key): bool
    {
        return (bool) ($this->features[$key] ?? false);
    }

    public function allowsTheme(Theme $theme): bool
    {
        return $this->theme_tier->allows($theme->tier);
    }

    public function hasUnlimitedGuests(): bool
    {
        return $this->max_guests === 0;
    }
}
