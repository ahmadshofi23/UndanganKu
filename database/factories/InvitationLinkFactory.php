<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\MagicLinkType;
use App\Models\Invitation;
use App\Models\InvitationLink;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InvitationLink> */
class InvitationLinkFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invitation_id' => Invitation::factory(),
            'type' => MagicLinkType::DataIntake,
            'token' => InvitationLink::generateToken(),
            'expires_at' => now()->addDays(30),
            'open_count' => 0,
        ];
    }

    public function review(): static
    {
        return $this->state([
            'type' => MagicLinkType::Review,
            'expires_at' => now()->addDays(14),
        ]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subDay()]);
    }

    public function revoked(): static
    {
        return $this->state(['revoked_at' => now()]);
    }
}
