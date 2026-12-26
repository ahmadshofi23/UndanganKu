<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Client;
use App\Models\Order;
use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $price = fake()->numberBetween(150_000, 750_000);

        return [
            'code' => Order::generateCode(),
            'client_id' => Client::factory(),
            'package_id' => Package::factory(),
            'requested_slug' => fake()->unique()->slug(2),
            'slug_reserved_until' => now()->addHours(48),
            'amount' => $price,
            'discount' => 0,
            'total' => $price,
            'status' => OrderStatus::Inquiry,
            'event_date' => fake()->dateTimeBetween('+1 month', '+10 months'),
            'source' => 'web',
            'revisions_used' => 0,
        ];
    }

    public function inquiry(): static
    {
        return $this->state(['status' => OrderStatus::Inquiry]);
    }

    public function paid(): static
    {
        return $this->state(['status' => OrderStatus::Paid]);
    }

    public function waitingData(): static
    {
        return $this->state(['status' => OrderStatus::WaitingData]);
    }

    public function inProgress(): static
    {
        return $this->state(['status' => OrderStatus::InProgress]);
    }

    public function inReview(): static
    {
        return $this->state(['status' => OrderStatus::InReview]);
    }

    public function published(): static
    {
        return $this->state(['status' => OrderStatus::Published]);
    }

    public function cancelled(): static
    {
        return $this->state([
            'status' => OrderStatus::Cancelled,
            'cancelled_reason' => 'Dibatalkan customer',
        ]);
    }

    /** Acara mendesak — untuk menguji pewarnaan prioritas di kanban. */
    public function urgent(): static
    {
        return $this->state(['event_date' => now()->addDays(5)]);
    }
}
