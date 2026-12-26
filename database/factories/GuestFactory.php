<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\Rsvp;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Guest> */
class GuestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invitation_id' => Invitation::factory(),
            'name' => fake('id_ID')->name(),
            'token' => Guest::generateToken(),
            'phone' => '62'.fake()->numerify('81#########'),
            'quota' => fake()->randomElement([1, 2]),
            'is_vip' => false,
            'opened_count' => 0,
        ];
    }

    public function opened(): static
    {
        return $this->state([
            'opened_at' => now()->subDays(2),
            'last_opened_at' => now()->subDay(),
            'opened_count' => fake()->numberBetween(1, 5),
        ]);
    }

    public function vip(): static
    {
        return $this->state([
            'is_vip' => true,
            'quota' => 4,
            'table_number' => 'VIP-'.fake()->numberBetween(1, 10),
        ]);
    }

    public function sent(): static
    {
        return $this->state(['wa_sent_at' => now()->subDays(3)]);
    }

    public function withRsvp(): static
    {
        return $this->afterCreating(function (Guest $guest) {
            Rsvp::factory()->create([
                'invitation_id' => $guest->invitation_id,
                'guest_id' => $guest->id,
                'name' => $guest->name,
            ]);
        });
    }
}
