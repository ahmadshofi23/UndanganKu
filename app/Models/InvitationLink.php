<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MagicLinkType;
use Database\Factories\InvitationLinkFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $invitation_id
 * @property MagicLinkType $type
 * @property string $token
 * @property Carbon $expires_at
 * @property Carbon|null $used_at
 * @property int $open_count
 * @property Carbon|null $revoked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Invitation|null $invitation
 *
 * @method static \Database\Factories\InvitationLinkFactory factory($count = null, $state = [])
 * @method static Builder<static>|InvitationLink newModelQuery()
 * @method static Builder<static>|InvitationLink newQuery()
 * @method static Builder<static>|InvitationLink query()
 * @method static Builder<static>|InvitationLink usable()
 * @method static Builder<static>|InvitationLink whereCreatedAt($value)
 * @method static Builder<static>|InvitationLink whereExpiresAt($value)
 * @method static Builder<static>|InvitationLink whereId($value)
 * @method static Builder<static>|InvitationLink whereInvitationId($value)
 * @method static Builder<static>|InvitationLink whereOpenCount($value)
 * @method static Builder<static>|InvitationLink whereRevokedAt($value)
 * @method static Builder<static>|InvitationLink whereToken($value)
 * @method static Builder<static>|InvitationLink whereType($value)
 * @method static Builder<static>|InvitationLink whereUpdatedAt($value)
 * @method static Builder<static>|InvitationLink whereUsedAt($value)
 *
 * @mixin \Eloquent
 */
class InvitationLink extends Model
{
    /** @use HasFactory<InvitationLinkFactory> */
    use HasFactory;

    protected $fillable = [
        'invitation_id',
        'type',
        'token',
        'expires_at',
        'used_at',
        'open_count',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => MagicLinkType::class,
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'token';
    }

    /** @return BelongsTo<Invitation, $this> */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    /** @param Builder<static> $query */
    public function scopeUsable(Builder $query): void
    {
        $query->whereNull('revoked_at')->where('expires_at', '>', now());
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isUsable(): bool
    {
        return ! $this->isRevoked() && ! $this->isExpired();
    }

    public function revoke(): void
    {
        $this->update(['revoked_at' => now()]);
    }

    public function markOpened(): void
    {
        $this->forceFill([
            'used_at' => now(),
            'open_count' => $this->open_count + 1,
        ])->saveQuietly();
    }

    public function url(): string
    {
        return route($this->type->routeName(), ['token' => $this->token]);
    }

    /** Token acak 32 byte, bukan turunan waktu (dokumen 12 §1). */
    public static function generateToken(): string
    {
        return Str::random(43);
    }
}
