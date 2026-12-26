<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\GuestCategory;
use App\Models\Invitation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GuestCategory> */
class GuestCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invitation_id' => Invitation::factory(),
            'name' => fake()->randomElement(['Keluarga', 'Rekan Kerja', 'Tetangga', 'Teman Kuliah']),
            'color' => fake()->hexColor(),
            'wa_template' => null,
            'sort_order' => 0,
        ];
    }
}
