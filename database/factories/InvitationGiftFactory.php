<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\GiftType;
use App\Models\Invitation;
use App\Models\InvitationGift;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InvitationGift> */
class InvitationGiftFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invitation_id' => Invitation::factory(),
            'type' => GiftType::Bank,
            'provider' => fake()->randomElement(['BCA', 'Mandiri', 'BNI', 'BRI']),
            'account_number' => fake()->numerify('##########'),
            'account_name' => fake('id_ID')->name(),
            'sort_order' => 0,
        ];
    }

    public function address(): static
    {
        return $this->state([
            'type' => GiftType::Address,
            'provider' => null,
            'account_number' => null,
            'account_name' => fake('id_ID')->name(),
            'address' => fake('id_ID')->address(),
        ]);
    }
}
