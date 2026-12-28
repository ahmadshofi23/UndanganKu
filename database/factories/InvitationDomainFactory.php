<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Invitation;
use App\Models\InvitationDomain;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvitationDomain>
 */
class InvitationDomainFactory extends Factory
{
    protected $model = InvitationDomain::class;

    public function definition(): array
    {
        return [
            'invitation_id' => Invitation::factory(),
            'host' => fake()->unique()->domainName(),
            'verification_token' => InvitationDomain::freshToken(),
            'verified_at' => null,
            'last_checked_at' => null,
        ];
    }

    public function verified(): static
    {
        return $this->state(fn () => [
            'verified_at' => now(),
            'last_checked_at' => now(),
        ]);
    }
}
