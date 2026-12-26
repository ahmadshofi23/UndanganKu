<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SectionVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SectionVariant> */
class SectionVariantFactory extends Factory
{
    public function definition(): array
    {
        $section = fake()->randomElement(['cover', 'profile', 'events', 'gallery']);

        return [
            'section_key' => $section,
            'variant_key' => $section.'-'.fake()->unique()->word(),
            'name' => ucfirst($section),
            'preview_image' => null,
            'supports' => ['requires' => [], 'optional' => [], 'options' => []],
            'default_options' => [],
            'min_photos' => 0,
            'phase' => 1,
            'is_active' => true,
        ];
    }
}
