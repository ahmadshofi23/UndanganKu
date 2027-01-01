<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ThemeTier;
use App\Http\Controllers\Controller;
use App\Models\Package;
use Inertia\Inertia;
use Inertia\Response;

class PackageListController extends Controller
{
    public function __invoke(): Response
    {
        $packages = Package::query()
            // Paket nonaktif IKUT tampil, tidak seperti tema pensiun di
            // dokumen 09 §9: paket nonaktif hanya hilang dari etalase, dan
            // satu-satunya cara mengaktifkannya lagi adalah dari halaman ini.
            // Menyembunyikannya berarti menguburnya untuk selamanya.
            ->withCount('orders')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Package $package): array => [
                'slug' => $package->slug,
                'name' => $package->name,
                'price' => $package->price,
                'durationDays' => $package->duration_days,
                'maxGuests' => $package->max_guests,
                'maxPhotos' => $package->max_photos,
                'maxRevisions' => $package->max_revisions,
                'themeTier' => $package->theme_tier->value,
                'themeTierLabel' => $package->theme_tier->label(),
                // Kunci yang hilang dari jsonb diisi false, supaya form tidak
                // mengirim null untuk fitur yang memang belum pernah disetel.
                'features' => collect(Package::FEATURE_KEYS)
                    ->mapWithKeys(fn (string $key): array => [$key => $package->hasFeature($key)])
                    ->all(),
                'isActive' => $package->is_active,
                'sortOrder' => $package->sort_order,
                'orders' => $package->orders_count,
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/Packages/Index', [
            'packages' => $packages,
            'tiers' => collect(ThemeTier::cases())
                ->map(fn (ThemeTier $tier): array => [
                    'value' => $tier->value,
                    'label' => $tier->label(),
                    // Tema tier mana saja yang terbuka oleh paket tier ini.
                    // Tanpa ini "Premium" hanyalah sebuah kata: tidak ada di
                    // layar yang memberi tahu bahwa ia juga memuat Basic.
                    'includes' => collect(ThemeTier::cases())
                        ->filter(fn (ThemeTier $theme): bool => $tier->allows($theme))
                        ->map(fn (ThemeTier $theme): string => $theme->label())
                        ->values()
                        ->all(),
                ])
                ->all(),
            'featureKeys' => collect(Package::FEATURE_KEYS)
                ->map(fn (string $key): array => [
                    'key' => $key,
                    // Kunci jsonb-nya teknis (`qr_checkin`); adminnya membaca
                    // teks yang sama dengan yang dibaca pelanggan di etalase.
                    'label' => __("package.features.{$key}"),
                ])
                ->all(),
        ]);
    }
}
