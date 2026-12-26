<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Order;
use App\Models\PaymentRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PaymentRecord> */
class PaymentRecordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'amount' => fake()->numberBetween(150_000, 750_000),
            'method' => fake()->randomElement(['transfer_bca', 'transfer_mandiri', 'qris', 'tunai']),
            'paid_at' => now(),
            'proof_path' => null,
            'note' => null,
        ];
    }
}
