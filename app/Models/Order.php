<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property int $client_id
 * @property int $package_id
 * @property int|null $theme_id
 * @property int|null $invitation_id
 * @property int|null $promo_code_id
 * @property string|null $requested_slug
 * @property Carbon|null $slug_reserved_until
 * @property int $amount
 * @property int $discount
 * @property int $total
 * @property string|null $checkin_pin
 * @property Carbon|null $checkin_pin_set_at
 * @property OrderStatus $status
 * @property Carbon|null $event_date
 * @property string $source
 * @property int $revisions_used
 * @property string|null $admin_notes
 * @property string|null $cancelled_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Client $client
 * @property-read Collection<int, OrderEvent> $events
 * @property-read int|null $events_count
 * @property-read Invitation|null $invitation
 * @property-read Package $package
 * @property-read Collection<int, PaymentRecord> $payments
 * @property-read int|null $payments_count
 * @property-read PromoCode|null $promoCode
 * @property-read Theme|null $theme
 *
 * @method static Builder<static>|Order active()
 * @method static \Database\Factories\OrderFactory factory($count = null, $state = [])
 * @method static Builder<static>|Order newModelQuery()
 * @method static Builder<static>|Order newQuery()
 * @method static Builder<static>|Order query()
 * @method static Builder<static>|Order urgent(int $days = 14)
 * @method static Builder<static>|Order whereAdminNotes($value)
 * @method static Builder<static>|Order whereAmount($value)
 * @method static Builder<static>|Order whereCancelledReason($value)
 * @method static Builder<static>|Order whereClientId($value)
 * @method static Builder<static>|Order whereCode($value)
 * @method static Builder<static>|Order whereCreatedAt($value)
 * @method static Builder<static>|Order whereDiscount($value)
 * @method static Builder<static>|Order whereEventDate($value)
 * @method static Builder<static>|Order whereId($value)
 * @method static Builder<static>|Order whereInvitationId($value)
 * @method static Builder<static>|Order wherePackageId($value)
 * @method static Builder<static>|Order wherePromoCodeId($value)
 * @method static Builder<static>|Order whereRequestedSlug($value)
 * @method static Builder<static>|Order whereRevisionsUsed($value)
 * @method static Builder<static>|Order whereSlugReservedUntil($value)
 * @method static Builder<static>|Order whereSource($value)
 * @method static Builder<static>|Order whereStatus($value)
 * @method static Builder<static>|Order whereThemeId($value)
 * @method static Builder<static>|Order whereTotal($value)
 * @method static Builder<static>|Order whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'client_id',
        'package_id',
        'theme_id',
        'event_type_id',
        'party_a_nickname',
        'party_b_nickname',
        'invitation_id',
        'promo_code_id',
        'requested_slug',
        'slug_reserved_until',
        'amount',
        'discount',
        'total',
        'status',
        'event_date',
        'source',
        'revisions_used',
        'admin_notes',
        'cancelled_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'event_date' => 'date',
            'slug_reserved_until' => 'datetime',
            'amount' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
            'checkin_pin' => 'encrypted',
            'checkin_pin_set_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** @return BelongsTo<Package, $this> */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /** @return BelongsTo<Theme, $this> */
    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    /** @return BelongsTo<EventType, $this> */
    public function eventType(): BelongsTo
    {
        return $this->belongsTo(EventType::class);
    }

    /** @return HasMany<OrderReminder, $this> */
    public function reminders(): HasMany
    {
        return $this->hasMany(OrderReminder::class);
    }

    /** @return BelongsTo<Invitation, $this> */
    /** Sisi seberang dari sinkronisasi di Invitation::booted(). */
    protected static function booted(): void
    {
        static::saved(function (self $order): void {
            if ($order->invitation_id === null
                || (! $order->wasRecentlyCreated && ! $order->wasChanged('invitation_id'))) {
                return;
            }

            Invitation::query()
                ->whereKey($order->invitation_id)
                ->where(fn ($query) => $query->whereNull('order_id')
                    ->orWhere('order_id', '!=', $order->id))
                ->update(['order_id' => $order->id]);
        });
    }

    /** @return BelongsTo<Invitation, $this> */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    /** @return BelongsTo<PromoCode, $this> */
    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    /** @return HasMany<OrderEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->latest();
    }

    /** @return HasMany<PaymentRecord, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(PaymentRecord::class);
    }

    /** Pesanan yang masih dikerjakan, diurutkan dari acara terdekat. */
    /** @param Builder<static> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereNotIn('status', [
            OrderStatus::Archived->value,
            OrderStatus::Cancelled->value,
            OrderStatus::Expired->value,
        ]);
    }

    /** Acara yang mendesak dan belum terbit — prioritas kerja sebenarnya. */
    /** @param Builder<static> $query */
    public function scopeUrgent(Builder $query, int $days = 14): void
    {
        $query->active()
            ->whereNotNull('event_date')
            ->whereDate('event_date', '<=', now()->addDays($days))
            ->where('status', '!=', OrderStatus::Published->value);
    }

    public function isSlugStillReserved(): bool
    {
        return $this->slug_reserved_until !== null
            && $this->slug_reserved_until->isFuture();
    }

    public function revisionsLeft(): int
    {
        return max(0, $this->package->max_revisions - $this->revisions_used);
    }

    public function hasRevisionsLeft(): bool
    {
        return $this->revisionsLeft() > 0;
    }

    public function daysToEvent(): ?int
    {
        return $this->event_date === null
            ? null
            // now() lebih dulu: selisih dihitung dari hari ini MENUJU acara,
            // sehingga acara mendatang bernilai positif.
            : (int) now()->startOfDay()->diffInDays($this->event_date->startOfDay(), absolute: false);
    }

    /**
     * Kode pesanan: UK- + 5 karakter base32 tanpa huruf rancu (I, O, 0, 1).
     * Bukan kredensial — /cek-pesanan tetap meminta nomor telepon.
     */
    public static function generateCode(): string
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

        do {
            $code = 'UK-'.collect(range(1, 5))
                ->map(fn () => $alphabet[random_int(0, strlen($alphabet) - 1)])
                ->implode('');
        } while (static::where('code', $code)->exists());

        return $code;
    }
}
