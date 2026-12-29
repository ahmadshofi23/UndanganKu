<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InvitationStatus;
use App\Enums\MagicLinkType;
use App\Enums\MediaCollection;
use Database\Factories\InvitationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property int|null $client_id
 * @property int $event_type_id
 * @property int $theme_version_id
 * @property string $slug
 * @property string $title
 * @property InvitationStatus $status
 * @property bool $is_demo
 * @property Carbon|null $published_at
 * @property Carbon|null $expires_at
 * @property array<array-key, mixed> $theme_overrides
 * @property array<array-key, mixed> $settings
 * @property string|null $og_image_path
 * @property int $view_count
 * @property int $wishes_count
 * @property Carbon|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $order_id
 * @property-read Client|null $client
 * @property-read EventType $eventType
 * @property-read \Illuminate\Database\Eloquent\Collection<int, InvitationEvent> $events
 * @property-read int|null $events_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, InvitationGift> $gifts
 * @property-read int|null $gifts_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, GuestCategory> $guestCategories
 * @property-read int|null $guest_categories_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Guest> $guests
 * @property-read int|null $guests_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, InvitationLink> $links
 * @property-read int|null $links_count
 * @property-read InvitationDomain|null $domain
 * @property-read \Illuminate\Database\Eloquent\Collection<int, InvitationExtension> $extensions
 * @property-read \Illuminate\Database\Eloquent\Collection<int, InvitationMedia> $media
 * @property-read int|null $media_count
 * @property-read Order|null $order
 * @property-read \Illuminate\Database\Eloquent\Collection<int, InvitationPerson> $persons
 * @property-read int|null $persons_count
 * @property-read InvitationEvent|null $primaryEvent
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Rsvp> $rsvps
 * @property-read int|null $rsvps_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, InvitationStory> $stories
 * @property-read int|null $stories_count
 * @property-read ThemeVersion $themeVersion
 * @property-read \Illuminate\Database\Eloquent\Collection<int, InvitationVisit> $visits
 * @property-read int|null $visits_count
 *
 * @method static Builder<static>|Invitation bySlug(string $slug)
 * @method static \Database\Factories\InvitationFactory factory($count = null, $state = [])
 * @method static Builder<static>|Invitation live()
 * @method static Builder<static>|Invitation newModelQuery()
 * @method static Builder<static>|Invitation newQuery()
 * @method static Builder<static>|Invitation notExpired()
 * @method static Builder<static>|Invitation onlyTrashed()
 * @method static Builder<static>|Invitation published()
 * @method static Builder<static>|Invitation query()
 * @method static Builder<static>|Invitation whereClientId($value)
 * @method static Builder<static>|Invitation whereCreatedAt($value)
 * @method static Builder<static>|Invitation whereDeletedAt($value)
 * @method static Builder<static>|Invitation whereEventTypeId($value)
 * @method static Builder<static>|Invitation whereExpiresAt($value)
 * @method static Builder<static>|Invitation whereId($value)
 * @method static Builder<static>|Invitation whereIsDemo($value)
 * @method static Builder<static>|Invitation whereOgImagePath($value)
 * @method static Builder<static>|Invitation whereOrderId($value)
 * @method static Builder<static>|Invitation wherePublishedAt($value)
 * @method static Builder<static>|Invitation whereSettings($value)
 * @method static Builder<static>|Invitation whereSlug($value)
 * @method static Builder<static>|Invitation whereStatus($value)
 * @method static Builder<static>|Invitation whereThemeOverrides($value)
 * @method static Builder<static>|Invitation whereThemeVersionId($value)
 * @method static Builder<static>|Invitation whereTitle($value)
 * @method static Builder<static>|Invitation whereUpdatedAt($value)
 * @method static Builder<static>|Invitation whereViewCount($value)
 * @method static Builder<static>|Invitation whereWishesCount($value)
 * @method static Builder<static>|Invitation withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Invitation withoutTrashed()
 *
 * @mixin \Eloquent
 */
class Invitation extends Model
{
    /** @use HasFactory<InvitationFactory> */
    use HasFactory;

    use SoftDeletes;

    /** Dihitung sekali per instance; invitationUrl() dipanggil sekali per tamu. */
    private ?string $publicUrl = null;

    protected $fillable = [
        'order_id',
        'client_id',
        'event_type_id',
        'theme_version_id',
        'slug',
        'title',
        'status',
        'is_demo',
        'published_at',
        'expires_at',
        'theme_overrides',
        'settings',
        'og_image_path',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvitationStatus::class,
            'is_demo' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'theme_overrides' => 'array',
            'settings' => 'array',
            'view_count' => 'integer',
            'wishes_count' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** Slug selalu disimpan lowercase (dokumen 04 §3). */
    public function setSlugAttribute(string $value): void
    {
        $this->attributes['slug'] = mb_strtolower($value);
    }

    // ---------------------------------------------------------------- relasi

    /** @return BelongsTo<Order, $this> */
    /**
     * Jaga agar orders.invitation_id dan invitations.order_id selalu sejalan.
     *
     * Skema menyimpan relasi 1:1 ini di dua kolom (dokumen 03), sehingga
     * keduanya bisa berbeda. Akibatnya nyata: portal customer membaca
     * invitation->order untuk tahu status dan batas foto paket, sementara
     * dashboard membaca order->invitation. Kalau hanya satu sisi terisi,
     * separuh aplikasi tidak melihat apa-apa tanpa satu pun pesan error.
     *
     * Disinkronkan lewat query builder, bukan save(), supaya tidak memicu
     * event ini lagi dari sisi seberang.
     */
    protected static function booted(): void
    {
        static::saved(function (self $invitation): void {
            if ($invitation->order_id === null
                || (! $invitation->wasRecentlyCreated && ! $invitation->wasChanged('order_id'))) {
                return;
            }

            Order::query()
                ->whereKey($invitation->order_id)
                ->where(fn ($query) => $query->whereNull('invitation_id')
                    ->orWhere('invitation_id', '!=', $invitation->id))
                ->update(['invitation_id' => $invitation->id]);
        });
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Apakah paket pesanan ini membuka sebuah fitur.
     *
     * Undangan demo dan undangan tanpa pesanan adalah milik platform,
     * bukan pelanggan. Keduanya dilepas: contoh tema di etalase harus
     * memperlihatkan kemampuan penuh temanya, dan mengunci contoh itu
     * ke paket termurah membuat etalase memamerkan sesuatu yang lebih
     * miskin daripada yang dijual. Yang dibeli pelangganlah yang
     * dibatasi, dan itu selalu punya pesanan.
     */
    public function packageAllows(string $feature): bool
    {
        if ($this->is_demo) {
            return true;
        }

        $package = $this->order?->package;

        return $package === null || $package->hasFeature($feature);
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** @return BelongsTo<EventType, $this> */
    public function eventType(): BelongsTo
    {
        return $this->belongsTo(EventType::class);
    }

    /** @return BelongsTo<ThemeVersion, $this> */
    public function themeVersion(): BelongsTo
    {
        return $this->belongsTo(ThemeVersion::class);
    }

    /** @return HasMany<InvitationPerson, $this> */
    public function persons(): HasMany
    {
        return $this->hasMany(InvitationPerson::class)->orderBy('sort_order');
    }

    /** @return HasMany<InvitationEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(InvitationEvent::class)->orderBy('sort_order');
    }

    /** @return HasOne<InvitationEvent, $this> */
    public function primaryEvent(): HasOne
    {
        return $this->hasOne(InvitationEvent::class)->where('is_primary', true);
    }

    /** @return HasMany<InvitationMedia, $this> */
    public function media(): HasMany
    {
        return $this->hasMany(InvitationMedia::class)->orderBy('sort_order');
    }

    /** @return HasMany<InvitationStory, $this> */
    public function stories(): HasMany
    {
        return $this->hasMany(InvitationStory::class)->orderBy('sort_order');
    }

    /** @return HasMany<InvitationGift, $this> */
    public function gifts(): HasMany
    {
        return $this->hasMany(InvitationGift::class)->orderBy('sort_order');
    }

    /** @return HasMany<InvitationLink, $this> */
    public function links(): HasMany
    {
        return $this->hasMany(InvitationLink::class);
    }

    /** @return HasMany<GuestCategory, $this> */
    public function guestCategories(): HasMany
    {
        return $this->hasMany(GuestCategory::class)->orderBy('sort_order');
    }

    /** @return HasMany<Guest, $this> */
    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    /** @return HasMany<Rsvp, $this> */
    public function rsvps(): HasMany
    {
        return $this->hasMany(Rsvp::class);
    }

    /** @return HasMany<InvitationVisit, $this> */
    public function visits(): HasMany
    {
        return $this->hasMany(InvitationVisit::class);
    }

    // ---------------------------------------------------------------- scope

    /** @param Builder<static> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', InvitationStatus::Published);
    }

    /** @param Builder<static> $query */
    public function scopeNotExpired(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** Undangan yang benar-benar bisa dibuka tamu. */
    /** @param Builder<static> $query */
    public function scopeLive(Builder $query): void
    {
        $query->published()->notExpired();
    }

    /** @param Builder<static> $query */
    public function scopeBySlug(Builder $query, string $slug): void
    {
        $query->whereRaw('lower(slug) = ?', [mb_strtolower($slug)]);
    }

    /** @return HasOne<InvitationDomain, $this> */
    public function domain(): HasOne
    {
        return $this->hasOne(InvitationDomain::class);
    }

    /** @return HasMany<InvitationExtension, $this> */
    public function extensions(): HasMany
    {
        return $this->hasMany(InvitationExtension::class)->latest('id');
    }

    // ---------------------------------------------------------------- status

    /**
     * Alamat publik undangan: domain kustom bila sudah terverifikasi.
     *
     * Satu tempat untuk semua tautan keluar — pesan WhatsApp, email,
     * pengingat, og:url. Kalau yang masuk dicocokkan lewat domain
     * kustom tapi yang keluar tetap memakai host aplikasi, pelanggan
     * membayar alamat yang tidak pernah ditautkan siapa pun.
     *
     * Skemanya ikut APP_URL, tidak dipatok https: penerbitan sertifikat
     * belum ada (dokumen 16 §4.8), jadi memaksa https akan menghasilkan
     * tautan yang mati di pemasangan mana pun yang belum punya TLS.
     */
    public function publicUrl(): string
    {
        return $this->publicUrl ??= $this->buildPublicUrl();
    }

    private function buildPublicUrl(): string
    {
        $domain = $this->relationLoaded('domain') ? $this->domain : $this->domain()->first();

        if ($domain === null || $domain->verified_at === null) {
            return route('invitation.show', ['slug' => $this->slug]);
        }

        $scheme = (string) parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';

        return $scheme.'://'.$domain->host.'/';
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isLive(): bool
    {
        return $this->status->isPubliclyVisible() && ! $this->isExpired();
    }

    /**
     * Sisa hari masa aktif: positif selagi hidup, negatif setelah mati.
     *
     * Versi sebelumnya menghitung ke arah sebaliknya — selisih dari
     * tanggal mati ke sekarang — sehingga undangan yang masih hidup dua
     * belas hari lagi melaporkan -12. Namanya menjanjikan sisa, jadi
     * sisa yang diberikan. (Tidak ada pemanggil yang bergantung pada
     * tanda lama; metode ini belum pernah dipakai.)
     *
     * Dibulatkan ke atas: sisa 11,9 hari dibaca orang sebagai 12, dan
     * sisa setengah hari sebagai 1 — bukan 0, yang terbaca "habis hari
     * ini" padahal undangannya masih bisa dibuka.
     */
    public function expiresInDays(): ?int
    {
        return $this->expires_at === null
            ? null
            : (int) ceil(now()->diffInDays($this->expires_at, absolute: false));
    }

    // ---------------------------------------------------------------- media

    public function cover(): ?InvitationMedia
    {
        return $this->media->firstWhere('collection', MediaCollection::Cover);
    }

    /** @return Collection<int, InvitationMedia> */
    public function gallery(): Collection
    {
        return $this->media->where('collection', MediaCollection::Gallery)->values();
    }

    public function music(): ?InvitationMedia
    {
        return $this->media->firstWhere('collection', MediaCollection::Music);
    }

    // ---------------------------------------------------------------- tema

    /**
     * Konfigurasi tema final: config versi tema digabung dengan override
     * per undangan. Objek digabung rekursif, array diganti total
     * (dokumen 07 §penggabungan).
     *
     * @return array<string, mixed>
     */
    public function resolvedConfig(): array
    {
        return static::deepMerge(
            $this->themeVersion->config ?? [],
            $this->theme_overrides ?? [],
        );
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    public static function deepMerge(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if (is_array($value) && ! array_is_list($value) && isset($base[$key]) && is_array($base[$key])) {
                $base[$key] = static::deepMerge($base[$key], $value);

                continue;
            }

            $base[$key] = $value;
        }

        return $base;
    }

    // ---------------------------------------------------------------- setting

    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key, $default);
    }

    public function locale(): string
    {
        return (string) $this->setting('locale', 'id');
    }

    public function rsvpEnabled(): bool
    {
        return (bool) $this->setting('rsvp_enabled', true);
    }

    public function wishesModerated(): bool
    {
        return (bool) $this->setting('wishes_moderation', false);
    }

    public function activeIntakeLink(): ?InvitationLink
    {
        return $this->links
            ->where('type', MagicLinkType::DataIntake)
            ->first(fn (InvitationLink $link) => $link->isUsable());
    }

    /**
     * Menyegarkan penghitung ucapan yang didenormalisasi. Dipanggil setelah
     * RSVP masuk atau moderasi berubah — bukan dihitung ulang tiap render
     * (dokumen 11 §7).
     */
    public function refreshRsvpCounters(): void
    {
        $count = $this->rsvps()->approved()->withMessage()->count();

        if ($count === $this->wishes_count) {
            return;
        }

        $this->forceFill(['wishes_count' => $count])->saveQuietly();
    }
}
