<?php

declare(strict_types=1);

namespace App\Services\Invitation;

use App\Enums\MediaCollection;
use App\Models\Invitation;
use App\Services\Guest\GuestResolution;

class RenderContextFactory
{
    public function __construct(
        private readonly ThemeResolver $resolver,
    ) {}

    /**
     * @param  array<string, mixed>|null  $config  Konfigurasi tema pengganti.
     *                                             Dipakai pratinjau builder, yang
     *                                             merender draf yang belum tersimpan
     *                                             di atas data undangan contoh.
     */
    public function make(
        Invitation $invitation,
        ?GuestResolution $guest = null,
        bool $preview = false,
        ?array $config = null,
    ): RenderContext {
        $invitation->loadMissing([
            'eventType',
            'themeVersion.theme',
            'persons',
            'events',
            'media',
            'stories.image',
            'gifts.qr',
        ]);

        $media = $invitation->media;

        $context = new RenderContext(
            invitation: $invitation,
            config: $config ?? $invitation->resolvedConfig(),
            persons: $invitation->persons,
            events: $invitation->events,
            primaryEvent: $invitation->events->firstWhere('is_primary', true)
                ?? $invitation->events->first(),
            cover: $media->firstWhere('collection', MediaCollection::Cover),
            gallery: $media->where('collection', MediaCollection::Gallery)->values(),
            music: $media->firstWhere('collection', MediaCollection::Music),
            stories: $invitation->stories,
            gifts: $invitation->gifts,
            wishes: $invitation->rsvps()
                ->approved()
                ->withMessage()
                ->publicOrder()
                ->limit(10)
                ->get(),
            guest: $guest,
            preview: $preview,
        );

        $this->resolver->apply($context);

        return $context;
    }
}
