<?php

declare(strict_types=1);

namespace App\Services\Invitation;

/**
 * Memeriksa apakah data undangan memenuhi `requires` sebuah varian.
 * Jalur ditulis dengan notasi titik dan dipetakan ke isi RenderContext.
 */
class RequirementChecker
{
    /**
     * @param  array<int, string>  $requirements
     * @return array<int, string> Jalur yang belum terpenuhi
     */
    public function missing(array $requirements, RenderContext $context): array
    {
        return array_values(array_filter(
            $requirements,
            fn (string $path) => ! $this->satisfied($path, $context),
        ));
    }

    public function satisfied(string $path, RenderContext $context): bool
    {
        return match (true) {
            $path === 'media.cover' => $context->cover !== null,
            $path === 'media.gallery' => $context->gallery->isNotEmpty(),
            $path === 'media.closing' => $context->cover !== null,
            $path === 'gifts' => $context->gifts->isNotEmpty(),
            $path === 'stories' => $context->stories->isNotEmpty(),
            $path === 'guest.is_registered' => $context->guest->isRegistered ?? false,
            $path === 'guest.table_number' => filled($context->guest?->guest?->table_number),

            str_starts_with($path, 'events.primary.') => $context->primaryEvent !== null
                && filled($context->primaryEvent->{substr($path, 15)}),

            str_starts_with($path, 'events.') => $context->events->isNotEmpty()
                && $context->events->every(fn ($event) => filled($event->{substr($path, 7)})),

            str_starts_with($path, 'persons.') => $context->persons->isNotEmpty()
                && $context->persons->every(fn ($person) => filled($person->{substr($path, 8)})),

            str_starts_with($path, 'settings.') => filled(
                data_get($context->invitation->settings, substr($path, 9)),
            ),

            /*
             * Undangan tanpa pesanan adalah undangan demo tema, bukan
             * milik customer — ia tidak punya paket, jadi batasan paket
             * tidak berlaku padanya. Tanpa ini, section berfitur seperti
             * `qr_guest` tidak pernah bisa dilihat di builder tema, dan
             * admin yang merancangnya melihat halaman kosong lalu
             * menyimpulkan temanya rusak.
             */
            str_starts_with($path, 'package.features.') => $context->invitation->order === null
                || (bool) data_get(
                    $context->invitation->order->package->features,
                    substr($path, 17),
                    false,
                ),

            default => true,
        };
    }
}
