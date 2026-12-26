<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PackageController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Public/Packages', [
            'packages' => Package::active()->orderBy('sort_order')->get()
                ->map(fn (Package $package) => [
                    'name' => $package->name,
                    'slug' => $package->slug,
                    'price' => $package->price,
                    'duration_days' => $package->duration_days,
                    'max_guests' => $package->max_guests,
                    'max_photos' => $package->max_photos,
                    'max_revisions' => $package->max_revisions,
                    'theme_tier' => $package->theme_tier->value,
                    'features' => $this->features($package),
                    'unlimited_guests' => $package->hasUnlimitedGuests(),
                ]),
        ]);
    }

    /**
     * Kunci fitur diterjemahkan di sini, bukan di Vue: daftarnya datang dari
     * jsonb dan kuncinya teknis (`qr_checkin`), bukan teks untuk dibaca.
     *
     * @return array<int, array{key: string, label: string, included: bool}>
     */
    private function features(Package $package): array
    {
        return collect($package->features ?? [])
            ->map(fn (mixed $included, string $key) => [
                'key' => $key,
                'label' => __("package.features.{$key}") === "package.features.{$key}"
                    ? Str::of($key)->replace('_', ' ')->ucfirst()->value()
                    : __("package.features.{$key}"),
                'included' => (bool) $included,
            ])
            ->values()
            ->all();
    }
}
