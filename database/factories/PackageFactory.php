<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ThemeTier;
use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Package> */
class PackageFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->word();

        return [
            'name' => ucfirst($name),
            'slug' => $name,
            'price' => fake()->numberBetween(150_000, 750_000),
            'duration_days' => 365,
            'max_guests' => 300,
            'max_photos' => 12,
            'max_revisions' => 3,
            'theme_tier' => ThemeTier::Premium,
            'features' => ['qr_checkin' => false, 'custom_music' => true],
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
