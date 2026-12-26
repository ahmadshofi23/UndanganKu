<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Attendance;
use App\Models\Invitation;
use App\Models\Rsvp;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Rsvp> */
class RsvpFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invitation_id' => Invitation::factory(),
            'guest_id' => null,
            'name' => fake('id_ID')->name(),
            'attendance' => fake()->randomElement(Attendance::cases()),
            'headcount' => fake()->numberBetween(1, 2),
            'message' => fake('id_ID')->sentence(),
            'is_approved' => true,
            'is_pinned' => false,
            'ip_hash' => Rsvp::hashIp(fake()->ipv4()),
        ];
    }

    public function attending(): static
    {
        return $this->state(['attendance' => Attendance::Hadir]);
    }

    public function notAttending(): static
    {
        return $this->state(['attendance' => Attendance::Tidak, 'headcount' => 0]);
    }

    public function pendingModeration(): static
    {
        return $this->state(['is_approved' => false]);
    }

    public function pinned(): static
    {
        return $this->state(['is_pinned' => true]);
    }

    /** Hanya mengirim ucapan tanpa menyatakan kehadiran. */
    public function messageOnly(): static
    {
        return $this->state(['attendance' => null, 'headcount' => 1]);
    }
}
