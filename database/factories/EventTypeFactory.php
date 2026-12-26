<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EventType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EventType> */
class EventTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'key' => fake()->unique()->slug(1),
            'name' => fake()->word(),
            'field_schema' => ['persons' => [], 'events' => []],
            'sample_data' => [],
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
