<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\ThemeCardResource;
use App\Models\Package;
use App\Models\Theme;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ThemeDetailController extends Controller
{
    public function __invoke(Theme $theme): Response
    {
        // Tema yang dipensiunkan tidak boleh muncul lewat tautan langsung.
        if (! Theme::selectable()->whereKey($theme->id)->exists()) {
            throw new NotFoundHttpException;
        }

        return Inertia::render('Public/ThemeDetail', [
            'theme' => (new ThemeCardResource($theme))->resolve(),

            // Paket yang tier-nya sanggup memakai tema ini.
            'packages' => Package::active()->orderBy('sort_order')->get()
                ->filter(fn (Package $package) => $package->allowsTheme($theme))
                ->map(fn (Package $package) => [
                    'name' => $package->name,
                    'slug' => $package->slug,
                    'price' => $package->price,
                    'duration_days' => $package->duration_days,
                    'max_guests' => $package->max_guests,
                    'max_photos' => $package->max_photos,
                    'max_revisions' => $package->max_revisions,
                ])
                ->values(),

            'related' => ThemeCardResource::collection(
                Theme::selectable()
                    ->whereKeyNot($theme->id)
                    ->where('category', $theme->category)
                    ->orderBy('sort_order')
                    ->limit(3)
                    ->get(),
            )->resolve(),
        ]);
    }
}
