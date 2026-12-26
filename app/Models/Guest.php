<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\GuestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $invitation_id
 * @property int|null $category_id
 * @property string $name
 * @property string $token
 * @property string|null $phone
 * @property int $quota
 * @property string|null $table_number
 * @property bool $is_vip
 * @property string|null $note
 * @property Carbon|null $opened_at
 * @property Carbon|null $last_opened_at
 * @property int $opened_count
 * @property Carbon|null $wa_sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read GuestCategory|null $category
 * @property-read GuestCheckin|null $checkin
 * @property-read Invitation|null $invitation
 * @property-read Rsvp|null $rsvp
 * @property-read Collection<int, InvitationVisit> $visits
 * @property-read int|null $visits_count
 *
 * @method static \Database\Factories\GuestFactory factory($count = null, $state = [])
 * @method static Builder<static>|Guest newModelQuery()
 * @method static Builder<static>|Guest newQuery()
 * @method static Builder<static>|Guest opened()
 * @method static Builder<static>|Guest query()
 * @method static Builder<static>|Guest unopened()
 * @method static Builder<static>|Guest whereCategoryId($value)
 * @method static Builder<static>|Guest whereCreatedAt($value)
 * @method static Builder<static>|Guest whereId($value)
 * @method static Builder<static>|Guest whereInvitationId($value)
 * @method static Builder<static>|Guest whereIsVip($value)
 * @method static Builder<static>|Guest whereLastOpenedAt($value)
 * @method static Builder<static>|Guest whereName($value)
 * @method static Builder<static>|Guest whereNote($value)
 * @method static Builder<static>|Guest whereOpenedAt($value)
 * @method static Builder<static>|Guest whereOpenedCount($value)
 * @method static Builder<static>|Guest wherePhone($value)
 * @method static Builder<static>|Guest whereQuota($value)
 * @method static Builder<static>|Guest whereTableNumber($value)
 * @method static Builder<static>|Guest whereToken($value)
 * @method static Builder<static>|Guest whereUpdatedAt($value)
 * @method static Builder<static>|Guest whereWaSentAt($value)
 *
 * @mixin \Eloquent
 */
class Guest extends Model
{
    /** @use HasFactory<GuestFactory> */
    use HasFactory;

    protected $fillable = [
        'invitation_id',
        'category_id',
        'name',
        'token',
        'phone',
        'quota',
        'table_number',
        'is_vip',
        'note',
        'opened_at',
        'last_opened_at',
        'opened_count',
        'wa_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'is_vip' => 'boolean',
            'quota' => 'integer',
            'opened_count' => 'integer',
            'opened_at' => 'datetime',
            'last_opened_at' => 'datetime',
            'wa_sent_at' => 'datetime',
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

    /** @return BelongsTo<GuestCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(GuestCategory::class, 'category_id');
    }

    /** @return HasOne<Rsvp, $this> */
    public function rsvp(): HasOne
    {
        return $this->hasOne(Rsvp::class);
    }

    /** @return HasOne<GuestCheckin, $this> */
    public function checkin(): HasOne
    {
        return $this->hasOne(GuestCheckin::class);
    }

    /** @return HasMany<InvitationVisit, $this> */
    public function visits(): HasMany
    {
        return $this->hasMany(InvitationVisit::class);
    }

    /** @param Builder<static> $query */
    public function scopeUnopened(Builder $query): void
    {
        $query->whereNull('opened_at');
    }

    /** @param Builder<static> $query */
    public function scopeOpened(Builder $query): void
    {
        $query->whereNotNull('opened_at');
    }

    public function hasOpened(): bool
    {
        return $this->opened_at !== null;
    }

    public function hasBeenSent(): bool
    {
        return $this->wa_sent_at !== null;
    }

    /** Link undangan personal untuk tamu ini. */
    public function invitationUrl(): string
    {
        return route('invitation.show', ['slug' => $this->invitation->slug]).'?to='.$this->token;
    }

    /** Catat pembukaan undangan; dijalankan lewat job agar render tidak melambat. */
    public function recordOpen(): void
    {
        $this->forceFill([
            'opened_at' => $this->opened_at ?? now(),
            'last_opened_at' => now(),
            'opened_count' => $this->opened_count + 1,
        ])->saveQuietly();
    }

    /**
     * Token tamu: 10 karakter base62. Cukup karena satu undangan hanya
     * punya ratusan tamu dan endpoint-nya dibatasi rate limit (dokumen 12 §1).
     */
    public static function generateToken(): string
    {
        $alphabet = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

        do {
            $token = '';
            for ($i = 0; $i < 10; $i++) {
                $token .= $alphabet[random_int(0, 61)];
            }
        } while (static::where('token', $token)->exists());

        return $token;
    }
}
