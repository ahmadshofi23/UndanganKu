<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InvitationStatus;
use App\Enums\MediaCollection;
use App\Enums\MediaType;
use App\Enums\PersonRole;
use App\Models\EventType;
use App\Models\Invitation;
use App\Models\InvitationEvent;
use App\Models\InvitationMedia;
use App\Models\InvitationPerson;
use App\Models\Theme;
use App\Models\ThemeVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Invitation> */
class InvitationFactory extends Factory
{
    public function definition(): array
    {
        $a = fake('id_ID')->firstNameFemale();
        $b = fake('id_ID')->firstNameMale();

        return [
            'event_type_id' => EventType::factory(),
            'theme_version_id' => fn () => ThemeVersion::factory()->published()
                ->for(Theme::factory())->create()->id,
            'slug' => str("$a-$b")->slug()->value().'-'.fake()->unique()->numberBetween(1, 9999),
            'title' => "The Wedding of $a & $b",
            'status' => InvitationStatus::Draft,
            'is_demo' => false,
            'theme_overrides' => [],
            'settings' => [
                'locale' => 'id',
                'guest_name_disclaimer' => 'Mohon maaf apabila terdapat kesalahan nama/gelar',
                'rsvp_enabled' => true,
                'wishes_enabled' => true,
                'wishes_moderation' => false,
            ],
        ];
    }

    public function published(): static
    {
        return $this->state([
            'status' => InvitationStatus::Published,
            'published_at' => now(),
            'expires_at' => now()->addYear(),
        ]);
    }

    public function expired(): static
    {
        return $this->state([
            'status' => InvitationStatus::Expired,
            'published_at' => now()->subYear(),
            'expires_at' => now()->subDay(),
        ]);
    }

    public function inReview(): static
    {
        return $this->state(['status' => InvitationStatus::InReview]);
    }

    public function demo(): static
    {
        return $this->state(['is_demo' => true]);
    }

    /** Sepasang mempelai lengkap dengan acara utama — bentuk minimum yang bisa dirender. */
    public function complete(): static
    {
        return $this->afterCreating(function (Invitation $invitation) {
            InvitationPerson::factory()->for($invitation)
                ->state(['role' => PersonRole::Bride, 'sort_order' => 1])->create();

            InvitationPerson::factory()->for($invitation)
                ->state(['role' => PersonRole::Groom, 'sort_order' => 2])->create();

            InvitationEvent::factory()->for($invitation)->primary()->create();

            InvitationMedia::factory()->for($invitation)->state([
                'type' => MediaType::Image,
                'collection' => MediaCollection::Cover,
            ])->create();
        });
    }

    public function withGallery(int $count = 6): static
    {
        return $this->afterCreating(function (Invitation $invitation) use ($count) {
            InvitationMedia::factory()->count($count)->for($invitation)->state([
                'type' => MediaType::Image,
                'collection' => MediaCollection::Gallery,
            ])->create();
        });
    }
}
