<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MediaCollection;
use App\Enums\MediaType;
use Database\Factories\InvitationMediaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $invitation_id
 * @property MediaType $type
 * @property MediaCollection $collection
 * @property string $disk
 * @property string $path
 * @property array<array-key, mixed> $variants
 * @property array{x: float, y: float, w: float, h: float}|null $crop
 * @property int|null $width
 * @property int|null $height
 * @property int $bytes
 * @property int $sort_order
 * @property string|null $caption
 * @property Carbon|null $processed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Invitation|null $invitation
 *
 * @method static \Database\Factories\InvitationMediaFactory factory($count = null, $state = [])
 * @method static Builder<static>|InvitationMedia newModelQuery()
 * @method static Builder<static>|InvitationMedia newQuery()
 * @method static Builder<static>|InvitationMedia query()
 * @method static Builder<static>|InvitationMedia unprocessed()
 * @method static Builder<static>|InvitationMedia whereBytes($value)
 * @method static Builder<static>|InvitationMedia whereCaption($value)
 * @method static Builder<static>|InvitationMedia whereCollection($value)
 * @method static Builder<static>|InvitationMedia whereCreatedAt($value)
 * @method static Builder<static>|InvitationMedia whereDisk($value)
 * @method static Builder<static>|InvitationMedia whereHeight($value)
 * @method static Builder<static>|InvitationMedia whereId($value)
 * @method static Builder<static>|InvitationMedia whereInvitationId($value)
 * @method static Builder<static>|InvitationMedia wherePath($value)
 * @method static Builder<static>|InvitationMedia whereProcessedAt($value)
 * @method static Builder<static>|InvitationMedia whereSortOrder($value)
 * @method static Builder<static>|InvitationMedia whereType($value)
 * @method static Builder<static>|InvitationMedia whereUpdatedAt($value)
 * @method static Builder<static>|InvitationMedia whereVariants($value)
 * @method static Builder<static>|InvitationMedia whereWidth($value)
 *
 * @mixin \Eloquent
 */
class InvitationMedia extends Model
{
    /** @use HasFactory<InvitationMediaFactory> */
    use HasFactory;

    protected $table = 'invitation_media';

    protected $fillable = [
        'invitation_id',
        'type',
        'collection',
        'disk',
        'path',
        'variants',
        'crop',
        'width',
        'height',
        'bytes',
        'sort_order',
        'caption',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => MediaType::class,
            'collection' => MediaCollection::class,
            'variants' => 'array',
            'crop' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Invitation, $this> */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    /** @param Builder<static> $query */
    public function scopeUnprocessed(Builder $query): void
    {
        $query->whereNull('processed_at');
    }

    public function isProcessed(): bool
    {
        return $this->processed_at !== null;
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    /** URL varian pada lebar tertentu; jatuh ke berkas asli bila belum diproses. */
    public function variantUrl(int $width): string
    {
        $path = $this->variants[(string) $width] ?? null;

        return $path !== null
            ? Storage::disk($this->disk)->url($path)
            : $this->url();
    }

    /**
     * Atribut srcset untuk <img> (dokumen 11 §2).
     * Sebelum varian jadi, kembalikan string kosong agar browser memakai src.
     */
    public function srcset(): string
    {
        if (! $this->isProcessed()) {
            return '';
        }

        return collect($this->variants)
            // Kunci jsonb berupa angka didekode PHP menjadi int, bukan string.
            ->map(fn (string $path, int|string $width) => Storage::disk($this->disk)->url($path)." {$width}w")
            ->values()
            ->implode(', ');
    }

    public function altText(): string
    {
        return $this->caption ?? 'Foto undangan';
    }
}
