<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\ThemeCardResource;
use App\Models\Package;
use App\Models\Theme;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Public/Home', [
            'featuredThemes' => ThemeCardResource::collection(
                Theme::selectable()->orderBy('sort_order')->limit(3)->get(),
            )->resolve(),
            'packages' => Package::active()->orderBy('sort_order')->get()
                ->map(fn (Package $package) => [
                    'name' => $package->name,
                    'slug' => $package->slug,
                    'price' => $package->price,
                    'duration_days' => $package->duration_days,
                ]),
        ]);
    }
}
