<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\InvitationEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $invitation_id
 * @property string $key
 * @property string $name
 * @property int $sort_order
 * @property bool $is_primary
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property string $timezone
 * @property string $venue_name
 * @property string|null $address
 * @property string|null $maps_url
 * @property float|null $lat
 * @property float|null $lng
 * @property string|null $static_map_path
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Invitation|null $invitation
 *
 * @method static \Database\Factories\InvitationEventFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereEndsAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereInvitationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereIsPrimary($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereLat($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereLng($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereMapsUrl($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereNote($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereSortOrder($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereStartsAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereStaticMapPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereTimezone($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationEvent whereVenueName($value)
 *
 * @mixin \Eloquent
 */
class InvitationEvent extends Model
{
    /** @use HasFactory<InvitationEventFactory> */
    use HasFactory;

    protected $fillable = [
        'invitation_id',
        'key',
        'name',
        'sort_order',
        'is_primary',
        'starts_at',
        'ends_at',
        'timezone',
        'venue_name',
        'address',
        'maps_url',
        'lat',
        'lng',
        'static_map_path',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    /**
     * Simpan selalu dalam UTC.
     *
     * Laravel memformat datetime sebagai 'Y-m-d H:i:s' tanpa offset, sehingga
     * Carbon bersona Asia/Jakarta akan ditafsirkan PostgreSQL sebagai UTC dan
     * tergeser 7 jam. Zona acara tetap tersimpan di kolom `timezone`, dan
     * ditampilkan lewat startsAtLocal() (dokumen 10 §3).
     */
    protected function setStartsAtAttribute(mixed $value): void
    {
        $this->attributes['starts_at'] = $this->toUtcString($value);
    }

    protected function setEndsAtAttribute(mixed $value): void
    {
        $this->attributes['ends_at'] = $this->toUtcString($value);
    }

    private function toUtcString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return CarbonImmutable::parse($value)->utc()->format('Y-m-d H:i:s');
    }

    /** @return BelongsTo<Invitation, $this> */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    /**
     * Waktu mulai dalam zona acara, bukan zona peramban tamu —
     * tamu luar kota harus melihat jam lokal acara (dokumen 10 §3).
     */
    public function startsAtLocal(): CarbonImmutable
    {
        return $this->starts_at->setTimezone($this->timezone);
    }

    public function endsAtLocal(): ?CarbonImmutable
    {
        return $this->ends_at?->setTimezone($this->timezone);
    }

    /** Akhir acara efektif; tanpa ends_at diasumsikan 6 jam (dokumen 06). */
    public function effectiveEnd(): CarbonImmutable
    {
        return $this->ends_at ?? $this->starts_at->addHours(6);
    }

    public function isOngoing(): bool
    {
        return now()->between($this->starts_at, $this->effectiveEnd());
    }

    public function isFinished(): bool
    {
        return now()->greaterThan($this->effectiveEnd());
    }

    /** Singkatan zona waktu Indonesia untuk ditampilkan (WIB/WITA/WIT). */
    public function timezoneLabel(): string
    {
        return match ($this->timezone) {
            'Asia/Jakarta' => 'WIB',
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => $this->startsAtLocal()->format('T'),
        };
    }

    public function mapsUrl(): ?string
    {
        if ($this->maps_url !== null) {
            return $this->maps_url;
        }

        if ($this->lat !== null && $this->lng !== null) {
            return "https://maps.google.com/?q={$this->lat},{$this->lng}";
        }

        return null;
    }
}
