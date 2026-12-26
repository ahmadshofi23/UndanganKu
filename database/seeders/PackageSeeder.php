<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ThemeTier;
use App\Models\Package;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            [
                'name' => 'Basic',
                'slug' => 'basic',
                'price' => 149_000,
                'duration_days' => 180,
                'max_guests' => 150,
                'max_photos' => 6,
                'max_revisions' => 1,
                'theme_tier' => ThemeTier::Basic,
                'features' => [
                    'qr_checkin' => false,
                    'custom_music' => false,
                    'video' => false,
                    'custom_domain' => false,
                    'remove_watermark' => false,
                    'guest_tracking' => true,
                ],
                'sort_order' => 1,
            ],
            [
                'name' => 'Premium',
                'slug' => 'premium',
                'price' => 299_000,
                'duration_days' => 365,
                'max_guests' => 500,
                'max_photos' => 15,
                'max_revisions' => 3,
                'theme_tier' => ThemeTier::Premium,
                'features' => [
                    'qr_checkin' => false,
                    'custom_music' => true,
                    'video' => true,
                    'custom_domain' => false,
                    'remove_watermark' => true,
                    'guest_tracking' => true,
                ],
                'sort_order' => 2,
            ],
            [
                'name' => 'Exclusive',
                'slug' => 'exclusive',
                'price' => 599_000,
                'duration_days' => 730,
                'max_guests' => 0, // tak terbatas
                'max_photos' => 30,
                'max_revisions' => 5,
                'theme_tier' => ThemeTier::Exclusive,
                'features' => [
                    'qr_checkin' => true,
                    'custom_music' => true,
                    'video' => true,
                    'custom_domain' => true,
                    'remove_watermark' => true,
                    'guest_tracking' => true,
                ],
                'sort_order' => 3,
            ],
        ];

        foreach ($packages as $package) {
            Package::updateOrCreate(['slug' => $package['slug']], $package);
        }
    }
}
