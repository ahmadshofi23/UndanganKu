<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ThemeStatus;
use App\Enums\ThemeTier;
use App\Models\Theme;
use App\Models\ThemeVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Theme> */
class ThemeFactory extends Factory
{
    public function definition(): array
    {
        // words() bertipe array|string di stub-nya; word() selalu string.
        // unique() pada kata pertama sudah membuat nama lengkapnya unik.
        $name = fake()->unique()->word().' '.fake()->word();
        $slug = str($name)->slug()->value();

        return [
            'name' => str($name)->title()->value(),
            'slug' => $slug,
            'category' => fake()->randomElement(['floral', 'minimalis', 'islami', 'rustic', 'luxury']),
            'event_type_keys' => ['wedding'],
            'thumbnail_path' => null,
            'tier' => ThemeTier::Basic,
            'status' => ThemeStatus::Published,
            'demo_slug' => $slug,
            'sort_order' => 0,
        ];
    }

    /** Tema dengan satu versi terbit yang sah — bentuk yang biasa dipakai test. */
    public function withPublishedVersion(): static
    {
        return $this->afterCreating(function ($theme) {
            ThemeVersion::factory()->published()->for($theme)->create();
        });
    }

    public function retired(): static
    {
        return $this->state(['status' => ThemeStatus::Retired]);
    }
}
