<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\VersionStatus;
use App\Models\Theme;
use App\Models\ThemeVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ThemeVersion> */
class ThemeVersionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'theme_id' => Theme::factory(),
            'version' => 1,
            'config' => self::baseConfig(),
            'changelog' => null,
            'status' => VersionStatus::Draft,
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state([
            'status' => VersionStatus::Published,
            'published_at' => now(),
        ]);
    }

    /** @return array<string, mixed> */
    public static function baseConfig(): array
    {
        return [
            'schema_version' => 1,
            'tokens' => [
                'color' => [
                    // Sage-700, bukan #8A9A5B: PublishValidator memblokir
                    // putih di atas sage lama (3,06:1), sehingga config
                    // bawaan factory tidak akan pernah bisa diterbitkan.
                    'primary' => '#5F6C3C',
                    'secondary' => '#BCC9AC',
                    'accent' => '#C9A227',
                    'bg' => '#FAF7F2',
                    'surface' => '#FFFFFF',
                    'text' => '#2E2A26',
                    'muted' => '#6E6760',
                    'on_primary' => '#FFFFFF',
                    'overlay' => '#1A1613',
                ],
                'font' => [
                    'display' => ['family' => 'Cormorant Garamond', 'weights' => [400, 600]],
                    'body' => ['family' => 'Inter', 'weights' => [400, 500]],
                    'script' => ['family' => 'Great Vibes', 'weights' => [400]],
                ],
                'radius' => 'lg',
                'frame' => 'arch',
                'ornament_set' => 'floral-sage',
                'animation' => 'fade-up',
            ],
            'sections' => [
                ['key' => 'cover', 'variant' => 'cover-arch', 'order' => 1, 'enabled' => true, 'options' => []],
                ['key' => 'profile', 'variant' => 'profile-dual', 'order' => 2, 'enabled' => true, 'options' => []],
                ['key' => 'countdown', 'variant' => 'countdown-box', 'order' => 3, 'enabled' => true, 'options' => []],
                ['key' => 'events', 'variant' => 'events-card', 'order' => 4, 'enabled' => true, 'options' => []],
                ['key' => 'rsvp', 'variant' => 'rsvp-card', 'order' => 5, 'enabled' => true, 'options' => []],
                ['key' => 'closing', 'variant' => 'closing-simple', 'order' => 6, 'enabled' => true, 'options' => []],
                ['key' => 'footer', 'variant' => 'footer-credit', 'order' => 7, 'enabled' => true, 'options' => []],
            ],
            'assets' => [],
        ];
    }
}
