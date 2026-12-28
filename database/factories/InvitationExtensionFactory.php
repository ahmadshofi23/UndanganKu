<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Invitation;
use App\Models\InvitationExtension;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvitationExtension>
 */
class InvitationExtensionFactory extends Factory
{
    protected $model = InvitationExtension::class;

    public function definition(): array
    {
        $dari = now()->addDays(fake()->numberBetween(1, 60));
        $hari = fake()->randomElement([30, 90, 180, 365]);

        return [
            'invitation_id' => Invitation::factory(),
            'payment_record_id' => null,
            'days' => $hari,
            'from_expires_at' => $dari,
            'to_expires_at' => $dari->copy()->addDays($hari),
            'extended_by' => User::factory(),
            'note' => null,
        ];
    }
}
