<?php

declare(strict_types=1);

namespace App\Services\Invitation;

use App\Models\Invitation;
use App\Models\InvitationEvent;
use App\Models\InvitationGift;
use App\Models\InvitationMedia;
use App\Models\InvitationPerson;
use App\Models\InvitationStory;
use App\Models\Rsvp;
use App\Services\Guest\GuestResolution;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Semua yang dibutuhkan partial Blade untuk merender satu undangan.
 * Partial hanya boleh membaca dari sini — tidak pernah mengakses model
 * atau query sendiri (dokumen 17).
 */
class RenderContext
{
    /** @var array<int, ResolvedSection> */
    public array $sections = [];

    /** @var array<int, ResolvedSection> */
    public array $floating = [];

    /** @var array<int, SkippedSection> */
    public array $skipped = [];

    /**
     * @param  array<string, mixed>  $config
     * @param  Collection<int, InvitationPerson>  $persons
     * @param  Collection<int, InvitationEvent>  $events
     * @param  Collection<int, InvitationMedia>  $gallery
     * @param  Collection<int, InvitationStory>  $stories
     * @param  Collection<int, InvitationGift>  $gifts
     * @param  Collection<int, Rsvp>  $wishes
     */
    public function __construct(
        public readonly Invitation $invitation,
        public readonly array $config,
        public readonly Collection $persons,
        public readonly Collection $events,
        public readonly ?InvitationEvent $primaryEvent,
        public readonly ?InvitationMedia $cover,
        public readonly Collection $gallery,
        public readonly ?InvitationMedia $music,
        public readonly Collection $stories,
        public readonly Collection $gifts,
        public readonly Collection $wishes,
        public readonly ?GuestResolution $guest,
        public readonly bool $preview = false,
    ) {}

    // ------------------------------------------------------------- tema

    /** @return array<string, mixed> */
    public function tokens(): array
    {
        return $this->config['tokens'] ?? [];
    }

    public function token(string $path, mixed $default = null): mixed
    {
        return data_get($this->config['tokens'] ?? [], $path, $default);
    }

    // ------------------------------------------------------------- data

    public function locale(): string
    {
        return $this->invitation->locale();
    }

    public function guestName(): string
    {
        return $this->guest->displayName ?? __('invitation.default_guest');
    }

    public function disclaimer(): ?string
    {
        return $this->invitation->setting('guest_name_disclaimer');
    }

    /**
     * Nama panggilan para tokoh, dipakai cover dan penutup.
     *
     * @return Collection<int, string>
     */
    public function nicknames(): Collection
    {
        return $this->persons->pluck('nickname')->filter()->values();
    }

    public function coupleLabel(string $separator = '&'): string
    {
        return $this->nicknames()->implode(" {$separator} ");
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return $this->invitation->setting($key, $default);
    }

    // ------------------------------------------------------------- meta

    /** Canonical tanpa ?to= agar pratinjau WhatsApp bisa di-cache bersama. */
    public function canonicalUrl(): string
    {
        /*
         * Di domain kustom alamat kanoniknya adalah akar: jalur /{slug}
         * sengaja ditutup di sana, jadi memakainya di og:url membuat
         * setiap pratinjau yang dibagikan tamu menunjuk halaman mati.
         */
        return $this->invitation->publicUrl();
    }

    public function ogImageUrl(): ?string
    {
        if ($this->invitation->og_image_path !== null) {
            return Storage::disk(config('undanganku.media_disk'))
                ->url($this->invitation->og_image_path);
        }

        if ($this->cover === null) {
            return null;
        }

        return url($this->cover->variantUrl(1200));
    }

    public function ogDescription(): string
    {
        return app(InvitationDate::class)->ogDescription($this->primaryEvent);
    }

    // ------------------------------------------------------------- section

    public function hasSection(string $key): bool
    {
        foreach ([...$this->sections, ...$this->floating] as $section) {
            if ($section->key === $key) {
                return true;
            }
        }

        return false;
    }

    public function floatingSection(string $key): ?ResolvedSection
    {
        foreach ($this->floating as $section) {
            if ($section->key === $key) {
                return $section;
            }
        }

        return null;
    }

    /** Anchor id untuk bottomnav dan scroll. */
    public function anchor(string $key): string
    {
        return "uk-{$key}";
    }
}
