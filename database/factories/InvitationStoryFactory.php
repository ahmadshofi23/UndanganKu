<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Invitation;
use App\Models\InvitationStory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InvitationStory> */
class InvitationStoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invitation_id' => Invitation::factory(),
            'date_label' => fake()->dateTimeBetween('-5 years', '-1 year')->format('F Y'),
            'title' => fake()->randomElement(['Pertemuan Pertama', 'Awal Hubungan', 'Lamaran']),
            'body' => fake('id_ID')->paragraph(),
            'sort_order' => 0,
        ];
    }
}
