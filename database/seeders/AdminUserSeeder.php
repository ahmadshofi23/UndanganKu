<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // Kata sandi awal wajib diganti saat login pertama.
        User::updateOrCreate(
            ['email' => 'admin@undanganku.test'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('ubah-kata-sandi-ini'),
                'role' => UserRole::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
