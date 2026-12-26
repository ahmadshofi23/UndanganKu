<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\EventType;
use App\Models\Package;
use App\Models\Theme;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderFormController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('Public/OrderForm', [
            'eventTypes' => EventType::orderBy('sort_order')->get()
                ->map(fn (EventType $type) => ['value' => $type->key, 'label' => $type->name]),

            'themes' => Theme::selectable()->orderBy('sort_order')->get()
                ->map(fn (Theme $theme) => [
                    'value' => $theme->slug,
                    'label' => $theme->name,
                    'tier' => $theme->tier->value,
                    'event_types' => $theme->event_type_keys ?? [],
                ]),

            'packages' => Package::active()->orderBy('sort_order')->get()
                ->map(fn (Package $package) => [
                    'value' => $package->slug,
                    'label' => $package->name,
                    'price' => $package->price,
                    'theme_tier' => $package->theme_tier->value,
                ]),

            // Tema yang diklik dari katalog ikut terbawa ke form.
            'preselect' => [
                'theme' => $request->string('tema')->value() ?: null,
                'package' => $request->string('paket')->value() ?: null,
            ],

            'reservationHours' => (int) config('undanganku.slug_reservation_hours', 48),
            'appUrl' => rtrim((string) config('app.url'), '/'),
        ]);
    }
}
