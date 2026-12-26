<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PersonRole;
use App\Models\Invitation;
use App\Models\InvitationPerson;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InvitationPerson> */
class InvitationPersonFactory extends Factory
{
    public function definition(): array
    {
        $full = fake('id_ID')->name();

        return [
            'invitation_id' => Invitation::factory(),
            'role' => PersonRole::Bride,
            'sort_order' => 1,
            'full_name' => $full,
            'nickname' => str($full)->explode(' ')->first(),
            'title_suffix' => fake()->randomElement([null, 'S.Kom.', 'S.I.Kom.', 'S.E.']),
            'child_order' => 'Putri pertama dari dua bersaudara',
            'father_name' => 'Bapak '.fake('id_ID')->firstNameMale(),
            'mother_name' => 'Ibu '.fake('id_ID')->firstNameFemale(),
            'instagram' => fake()->userName(),
        ];
    }
}
