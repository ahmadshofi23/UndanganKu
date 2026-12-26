<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PromoType;
use App\Models\PromoCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PromoCode> */
class PromoCodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => mb_strtoupper(fake()->unique()->bothify('PROMO##??')),
            'type' => PromoType::Percent,
            'value' => 10,
            'quota' => 100,
            'used_count' => 0,
            'valid_until' => now()->addMonths(3),
            'is_active' => true,
        ];
    }
}
