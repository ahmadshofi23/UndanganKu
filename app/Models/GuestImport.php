<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GuestImportStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $invitation_id
 * @property GuestImportStatus $status
 * @property string $source
 * @property int $total
 * @property int $imported
 * @property int $skipped
 * @property int|null $category_id
 * @property array<int, array<string, mixed>>|null $rows
 * @property array<int, string> $duplicates
 * @property string|null $message
 * @property Carbon|null $finished_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Invitation $invitation
 */
class GuestImport extends Model
{
    protected $fillable = [
        'invitation_id',
        'status',
        'source',
        'total',
        'category_id',
        'rows',
    ];

    /** @return BelongsTo<Invitation, $this> */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    /** @param Builder<static> $query */
    public function scopeRunning(Builder $query): void
    {
        $query->whereIn('status', [GuestImportStatus::Pending, GuestImportStatus::Processing]);
    }

    /**
     * Bentuk yang dikirim ke halaman.
     *
     * @return array<string, mixed>
     */
    public function toPanel(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'statusLabel' => $this->status->label(),
            'running' => $this->status->isRunning(),
            'total' => $this->total,
            'imported' => $this->imported,
            'skipped' => $this->skipped,
            'duplicates' => $this->duplicates,
            'message' => $this->message,
        ];
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => GuestImportStatus::class,
            'duplicates' => 'array',
            'rows' => 'array',
            'finished_at' => 'datetime',
        ];
    }
}
