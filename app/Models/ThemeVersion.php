<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\VersionStatus;
use Database\Factories\ThemeVersionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $theme_id
 * @property int $version
 * @property array<array-key, mixed> $config
 * @property string|null $changelog
 * @property VersionStatus $status
 * @property Carbon|null $published_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $author
 * @property-read Collection<int, Invitation> $invitations
 * @property-read int|null $invitations_count
 * @property-read Theme $theme
 *
 * @method static \Database\Factories\ThemeVersionFactory factory($count = null, $state = [])
 * @method static Builder<static>|ThemeVersion newModelQuery()
 * @method static Builder<static>|ThemeVersion newQuery()
 * @method static Builder<static>|ThemeVersion published()
 * @method static Builder<static>|ThemeVersion query()
 * @method static Builder<static>|ThemeVersion whereChangelog($value)
 * @method static Builder<static>|ThemeVersion whereConfig($value)
 * @method static Builder<static>|ThemeVersion whereCreatedAt($value)
 * @method static Builder<static>|ThemeVersion whereCreatedBy($value)
 * @method static Builder<static>|ThemeVersion whereId($value)
 * @method static Builder<static>|ThemeVersion wherePublishedAt($value)
 * @method static Builder<static>|ThemeVersion whereStatus($value)
 * @method static Builder<static>|ThemeVersion whereThemeId($value)
 * @method static Builder<static>|ThemeVersion whereUpdatedAt($value)
 * @method static Builder<static>|ThemeVersion whereVersion($value)
 *
 * @mixin \Eloquent
 */
class ThemeVersion extends Model
{
    /** @use HasFactory<ThemeVersionFactory> */
    use HasFactory;

    protected $fillable = [
        'theme_id',
        'version',
        'config',
        'changelog',
        'status',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
            'status' => VersionStatus::class,
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Theme, $this> */
    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<Invitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /** @param Builder<static> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', VersionStatus::Published);
    }

    /** @return array<string, mixed> */
    public function tokens(): array
    {
        return $this->config['tokens'] ?? [];
    }

    /** @return array<int, array<string, mixed>> */
    public function sections(): array
    {
        return $this->config['sections'] ?? [];
    }
}
