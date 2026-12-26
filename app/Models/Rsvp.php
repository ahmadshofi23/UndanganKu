<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Attendance;
use Database\Factories\RsvpFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * RSVP dan ucapan digabung dalam satu baris: tamu mengisi satu form berisi
 * nama, kehadiran, jumlah orang, dan ucapan sekaligus (dokumen 03 §6).
 *
 * @property int $id
 * @property int $invitation_id
 * @property int|null $guest_id
 * @property string $name
 * @property Attendance|null $attendance
 * @property int $headcount
 * @property string|null $message
 * @property bool $is_approved
 * @property bool $is_pinned
 * @property string|null $ip_hash
 * @property string|null $user_agent_hash
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Guest|null $guest
 * @property-read Invitation|null $invitation
 *
 * @method static Builder<static>|Rsvp approved()
 * @method static Builder<static>|Rsvp attending()
 * @method static \Database\Factories\RsvpFactory factory($count = null, $state = [])
 * @method static Builder<static>|Rsvp newModelQuery()
 * @method static Builder<static>|Rsvp newQuery()
 * @method static Builder<static>|Rsvp pendingModeration()
 * @method static Builder<static>|Rsvp publicOrder()
 * @method static Builder<static>|Rsvp query()
 * @method static Builder<static>|Rsvp whereAttendance($value)
 * @method static Builder<static>|Rsvp whereCreatedAt($value)
 * @method static Builder<static>|Rsvp whereGuestId($value)
 * @method static Builder<static>|Rsvp whereHeadcount($value)
 * @method static Builder<static>|Rsvp whereId($value)
 * @method static Builder<static>|Rsvp whereInvitationId($value)
 * @method static Builder<static>|Rsvp whereIpHash($value)
 * @method static Builder<static>|Rsvp whereIsApproved($value)
 * @method static Builder<static>|Rsvp whereIsPinned($value)
 * @method static Builder<static>|Rsvp whereMessage($value)
 * @method static Builder<static>|Rsvp whereName($value)
 * @method static Builder<static>|Rsvp whereUpdatedAt($value)
 * @method static Builder<static>|Rsvp whereUserAgentHash($value)
 * @method static Builder<static>|Rsvp withMessage()
 *
 * @mixin \Eloquent
 */
class Rsvp extends Model
{
    /** @use HasFactory<RsvpFactory> */
    use HasFactory;

    protected $fillable = [
        'invitation_id',
        'guest_id',
        'name',
        'attendance',
        'headcount',
        'message',
        'is_approved',
        'is_pinned',
        'ip_hash',
        'user_agent_hash',
    ];

    protected function casts(): array
    {
        return [
            'attendance' => Attendance::class,
            'headcount' => 'integer',
            'is_approved' => 'boolean',
            'is_pinned' => 'boolean',
        ];
    }

    /** @return BelongsTo<Invitation, $this> */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    /** @return BelongsTo<Guest, $this> */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    /** Ucapan yang boleh tampil ke publik. */
    /** @param Builder<static> $query */
    public function scopeApproved(Builder $query): void
    {
        $query->where('is_approved', true);
    }

    /** @param Builder<static> $query */
    public function scopePendingModeration(Builder $query): void
    {
        $query->where('is_approved', false);
    }

    /** @param Builder<static> $query */
    public function scopeWithMessage(Builder $query): void
    {
        $query->whereNotNull('message')->where('message', '!=', '');
    }

    /** @param Builder<static> $query */
    public function scopeAttending(Builder $query): void
    {
        $query->where('attendance', Attendance::Hadir);
    }

    /** Urutan daftar ucapan publik: disematkan dulu, lalu terbaru. */
    /** @param Builder<static> $query */
    public function scopePublicOrder(Builder $query): void
    {
        $query->orderByDesc('is_pinned')->orderByDesc('id');
    }

    public function hasMessage(): bool
    {
        return $this->message !== null && $this->message !== '';
    }

    /** Hash IP dengan APP_KEY; IP mentah tidak pernah disimpan (dokumen 12 §4). */
    public static function hashIp(?string $ip): ?string
    {
        if ($ip === null || $ip === '') {
            return null;
        }

        return hash('sha256', $ip.config('app.key'));
    }
}
