<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ThemeStatus;
use App\Enums\ThemeTier;
use App\Enums\VersionStatus;
use Database\Factories\ThemeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $category
 * @property array<array-key, mixed> $event_type_keys
 * @property string|null $thumbnail_path
 * @property ThemeTier $tier
 * @property ThemeStatus $status
 * @property string|null $demo_slug
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ThemeVersion|null $publishedVersion
 * @property-read Collection<int, Invitation> $invitations
 * @property-read int|null $invitations_count
 * @property-read Collection<int, ThemeVersion> $versions
 * @property-read int|null $versions_count
 *
 * @method static \Database\Factories\ThemeFactory factory($count = null, $state = [])
 * @method static Builder<static>|Theme forEventType(string $eventTypeKey)
 * @method static Builder<static>|Theme newModelQuery()
 * @method static Builder<static>|Theme newQuery()
 * @method static Builder<static>|Theme query()
 * @method static Builder<static>|Theme selectable()
 * @method static Builder<static>|Theme whereCategory($value)
 * @method static Builder<static>|Theme whereCreatedAt($value)
 * @method static Builder<static>|Theme whereDemoSlug($value)
 * @method static Builder<static>|Theme whereEventTypeKeys($value)
 * @method static Builder<static>|Theme whereId($value)
 * @method static Builder<static>|Theme whereName($value)
 * @method static Builder<static>|Theme whereSlug($value)
 * @method static Builder<static>|Theme whereSortOrder($value)
 * @method static Builder<static>|Theme whereStatus($value)
 * @method static Builder<static>|Theme whereThumbnailPath($value)
 * @method static Builder<static>|Theme whereTier($value)
 * @method static Builder<static>|Theme whereUpdatedAt($value)
 * @method static Builder<static>|Theme whereUsageCount($value)
 *
 * @mixin \Eloquent
 */
class Theme extends Model
{
    /** @use HasFactory<ThemeFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'category',
        'event_type_keys',
        'thumbnail_path',
        'tier',
        'status',
        'demo_slug',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'event_type_keys' => 'array',
            'tier' => ThemeTier::class,
            'status' => ThemeStatus::class,
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return HasMany<ThemeVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(ThemeVersion::class);
    }

    /**
     * Versi terbit terakhir — yang dipakai undangan baru.
     *
     * @return HasOne<ThemeVersion, $this>
     */
    public function publishedVersion(): HasOne
    {
        /*
         * Batasan "terbit" harus masuk ke dalam subquery agregat, bukan
         * ditempel di query luar. ->published()->latestOfMany('version')
         * mengambil MAX(version) dari SELURUH versi lalu baru menyaring
         * statusnya, sehingga tema yang sedang digarap draf v2 kehilangan
         * versi terbitnya sama sekali: hilang dari daftar tema di editor
         * undangan, dan tidak bisa dipakai undangan baru — padahal v1-nya
         * masih terbit dan dipakai tamu.
         */
        return $this->hasOne(ThemeVersion::class)->ofMany(
            ['version' => 'max'],
            fn (Builder $query) => $query->where('status', VersionStatus::Published),
        );
    }

    /**
     * Undangan yang memakai tema ini, lewat versinya.
     *
     * Jumlah pemakaian dihitung dari sini, bukan dari kolom penghitung:
     * penghitung yang tidak ada yang memperbaruinya akan menampilkan nol
     * selamanya, dan nol yang terlihat resmi lebih menyesatkan daripada
     * tidak ada angka sama sekali.
     *
     * @return HasManyThrough<Invitation, ThemeVersion, $this>
     */
    public function invitations(): HasManyThrough
    {
        return $this->hasManyThrough(Invitation::class, ThemeVersion::class);
    }

    /** Tampil di katalog publik. */
    /** @param Builder<static> $query */
    public function scopeSelectable(Builder $query): void
    {
        $query->where('status', ThemeStatus::Published);
    }

    /** @param Builder<static> $query */
    public function scopeForEventType(Builder $query, string $eventTypeKey): void
    {
        $query->whereJsonContains('event_type_keys', $eventTypeKey);
    }

    public function supportsEventType(string $key): bool
    {
        return in_array($key, $this->event_type_keys ?? [], strict: true);
    }
}
