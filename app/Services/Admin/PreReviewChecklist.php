<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\MediaCollection;
use App\Models\Invitation;

/**
 * Daftar hal yang harus beres sebelum undangan dikirim ke customer.
 *
 * Gunanya bukan memblokir, tapi menangkap kelalaian yang mahal: undangan
 * yang terkirim tanpa tanggal acara atau tanpa foto sampul membuat admin
 * terlihat ceroboh di mata pelanggan yang sudah membayar.
 */
class PreReviewChecklist
{
    /** @return array<int, array{key: string, label: string, done: bool, tab: string, blocking: bool}> */
    public function for(Invitation $invitation): array
    {
        $invitation->loadMissing(['persons', 'events', 'media', 'themeVersion']);

        $items = [
            [
                'key' => 'persons',
                'label' => 'Kedua mempelai sudah diisi',
                'done' => $invitation->persons->count() >= 2,
                'tab' => 'data',
                'blocking' => true,
            ],
            [
                'key' => 'nicknames',
                'label' => 'Nama panggilan terisi',
                'done' => $invitation->persons->isNotEmpty()
                    && $invitation->persons->every(fn ($person) => filled($person->nickname)),
                'tab' => 'data',
                'blocking' => true,
            ],
            [
                'key' => 'events',
                'label' => 'Minimal satu acara sudah diisi',
                'done' => $invitation->events->isNotEmpty(),
                'tab' => 'data',
                'blocking' => true,
            ],
            [
                'key' => 'primary_event',
                'label' => 'Ada acara utama (dasar hitung mundur)',
                'done' => $invitation->events->contains('is_primary', true),
                'tab' => 'data',
                'blocking' => true,
            ],
            [
                'key' => 'venue',
                'label' => 'Semua acara punya nama tempat',
                'done' => $invitation->events->isNotEmpty()
                    && $invitation->events->every(fn ($event) => filled($event->venue_name)),
                'tab' => 'data',
                'blocking' => true,
            ],
            [
                'key' => 'cover',
                'label' => 'Foto sampul sudah diunggah',
                'done' => $invitation->media->contains('collection', MediaCollection::Cover),
                'tab' => 'data',
                'blocking' => true,
            ],
            [
                'key' => 'gallery',
                'label' => 'Galeri punya foto',
                'done' => $invitation->media->contains('collection', MediaCollection::Gallery),
                'tab' => 'data',
                'blocking' => false,
            ],
            [
                'key' => 'og_image',
                'label' => 'Gambar pratinjau WhatsApp sudah dibuat',
                'done' => $invitation->og_image_path !== null,
                'tab' => 'seo',
                'blocking' => false,
            ],
            [
                'key' => 'media_processed',
                'label' => 'Semua foto sudah diproses jadi WebP',
                'done' => $invitation->media
                    ->reject(fn ($media) => $media->collection === MediaCollection::Music)
                    ->every(fn ($media) => $media->isProcessed()),
                'tab' => 'data',
                'blocking' => false,
            ],
        ];

        return $items;
    }

    /** @return array<int, string> Label yang masih kurang dan memblokir */
    public function blockers(Invitation $invitation): array
    {
        return collect($this->for($invitation))
            ->filter(fn (array $item) => $item['blocking'] && ! $item['done'])
            ->pluck('label')
            ->values()
            ->all();
    }

    public function isReady(Invitation $invitation): bool
    {
        return $this->blockers($invitation) === [];
    }
}
