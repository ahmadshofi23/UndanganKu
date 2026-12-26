<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Invitation;
use App\Models\InvitationVisit;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InvitationVisit> */
class InvitationVisitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invitation_id' => Invitation::factory(),
            'guest_id' => null,
            'referrer' => 'https://wa.me/',
            'device' => fake()->randomElement(['mobile', 'desktop', 'tablet']),
        ];
    }
}
