<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Invitation;
use App\Models\InvitationEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InvitationEvent> */
class InvitationEventFactory extends Factory
{
    public function definition(): array
    {
        $starts = fake()->dateTimeBetween('+1 month', '+8 months');

        return [
            'invitation_id' => Invitation::factory(),
            'key' => 'resepsi',
            'name' => 'Resepsi',
            'sort_order' => 2,
            'is_primary' => false,
            'starts_at' => $starts,
            'ends_at' => (clone $starts)->modify('+4 hours'),
            'timezone' => 'Asia/Jakarta',
            'venue_name' => 'Gedung '.fake('id_ID')->lastName(),
            'address' => fake('id_ID')->address(),
            'maps_url' => 'https://maps.google.com/?q=-6.2,106.8',
            'lat' => -6.2,
            'lng' => 106.8,
        ];
    }

    public function primary(): static
    {
        return $this->state([
            'key' => 'akad',
            'name' => 'Akad Nikah',
            'sort_order' => 1,
            'is_primary' => true,
        ]);
    }

    public function ongoing(): static
    {
        return $this->state([
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(3),
        ]);
    }

    public function finished(): static
    {
        return $this->state([
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDays(2)->addHours(4),
        ]);
    }
}
