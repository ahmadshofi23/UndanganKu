<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SectionVariantFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $section_key
 * @property string $variant_key
 * @property string $name
 * @property string|null $preview_image
 * @property array<array-key, mixed> $supports
 * @property array<array-key, mixed> $default_options
 * @property int $min_photos
 * @property int $phase
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static>|SectionVariant active()
 * @method static \Database\Factories\SectionVariantFactory factory($count = null, $state = [])
 * @method static Builder<static>|SectionVariant newModelQuery()
 * @method static Builder<static>|SectionVariant newQuery()
 * @method static Builder<static>|SectionVariant query()
 * @method static Builder<static>|SectionVariant whereCreatedAt($value)
 * @method static Builder<static>|SectionVariant whereDefaultOptions($value)
 * @method static Builder<static>|SectionVariant whereId($value)
 * @method static Builder<static>|SectionVariant whereIsActive($value)
 * @method static Builder<static>|SectionVariant whereMinPhotos($value)
 * @method static Builder<static>|SectionVariant whereName($value)
 * @method static Builder<static>|SectionVariant wherePhase($value)
 * @method static Builder<static>|SectionVariant wherePreviewImage($value)
 * @method static Builder<static>|SectionVariant whereSectionKey($value)
 * @method static Builder<static>|SectionVariant whereSupports($value)
 * @method static Builder<static>|SectionVariant whereUpdatedAt($value)
 * @method static Builder<static>|SectionVariant whereVariantKey($value)
 *
 * @mixin \Eloquent
 */
class SectionVariant extends Model
{
    /** @use HasFactory<SectionVariantFactory> */
    use HasFactory;

    protected $fillable = [
        'section_key',
        'variant_key',
        'name',
        'preview_image',
        'supports',
        'default_options',
        'min_photos',
        'phase',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'supports' => 'array',
            'default_options' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /** @param Builder<static> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Partial Blade yang merender varian ini. */
    public function viewPath(): string
    {
        return "invitation.sections.{$this->section_key}.{$this->variant_key}";
    }
}
