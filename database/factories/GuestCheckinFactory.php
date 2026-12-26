<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Guest;
use App\Models\GuestCheckin;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GuestCheckin> */
class GuestCheckinFactory extends Factory
{
    public function definition(): array
    {
        return [
            'guest_id' => Guest::factory(),
            'checked_in_at' => now(),
            'checked_in_by' => fake('id_ID')->firstName(),
            'headcount' => 1,
        ];
    }
}
