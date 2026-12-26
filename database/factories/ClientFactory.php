<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Client> */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake('id_ID')->name(),
            'phone' => '62'.fake()->unique()->numerify('81#########'),
            'email' => fake()->unique()->safeEmail(),
            'instagram' => fake()->userName(),
            'notes' => null,
        ];
    }
}
