<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\MediaCollection;
use App\Enums\MediaType;
use App\Models\Invitation;
use App\Models\InvitationMedia;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InvitationMedia> */
class InvitationMediaFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->uuid();

        return [
            'invitation_id' => Invitation::factory(),
            'type' => MediaType::Image,
            'collection' => MediaCollection::Gallery,
            'disk' => 'public',
            'path' => "invitations/{$name}.jpg",
            'variants' => [
                '400' => "invitations/{$name}-400.webp",
                '800' => "invitations/{$name}-800.webp",
                '1200' => "invitations/{$name}-1200.webp",
            ],
            'width' => 1200,
            'height' => 1800,
            'bytes' => fake()->numberBetween(80_000, 180_000),
            'sort_order' => 0,
            'processed_at' => now(),
        ];
    }

    /** Varian belum dibuat job — halaman harus tetap memakai berkas asli. */
    public function unprocessed(): static
    {
        return $this->state([
            'variants' => [],
            'processed_at' => null,
        ]);
    }

    public function cover(): static
    {
        return $this->state(['collection' => MediaCollection::Cover]);
    }

    public function music(): static
    {
        return $this->state([
            'type' => MediaType::Audio,
            'collection' => MediaCollection::Music,
            'path' => 'invitations/'.fake()->uuid().'.mp3',
            'variants' => [],
            'width' => null,
            'height' => null,
        ]);
    }
}
