<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Enums\ThemeTier;
use App\Http\Controllers\Controller;
use App\Http\Resources\ThemeCardResource;
use App\Models\EventType;
use App\Models\Theme;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ThemeCatalogController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $filters = [
            'category' => $request->string('category')->value() ?: null,
            'event_type' => $request->string('event_type')->value() ?: null,
            'tier' => $request->string('tier')->value() ?: null,
        ];

        $themes = Theme::selectable()
            ->when($filters['category'], fn (Builder $q, string $v) => $q->where('category', $v))
            ->when($filters['tier'], fn (Builder $q, string $v) => $q->where('tier', $v))
            ->when($filters['event_type'], fn (Builder $q, string $v) => $q->forEventType($v))
            ->orderBy('sort_order')
            ->get();

        return Inertia::render('Public/ThemeCatalog', [
            'themes' => ThemeCardResource::collection($themes)->resolve(),
            'filters' => $filters,
            'facets' => $this->facets(),
        ]);
    }

    /**
     * Facet dihitung dari seluruh tema yang bisa dipilih, bukan dari hasil
     * yang sudah terfilter — kalau tidak, memilih satu filter akan membuat
     * pilihan lainnya menghilang.
     *
     * @return array<string, mixed>
     */
    private function facets(): array
    {
        $themes = Theme::selectable()->get();

        $categories = $themes->groupBy('category')
            ->map(fn ($group, $value) => [
                'value' => (string) $value,
                'label' => ucfirst((string) $value),
                'count' => $group->count(),
            ])
            ->values();

        $eventTypes = EventType::query()->orderBy('sort_order')->get()
            ->map(fn (EventType $type) => [
                'value' => $type->key,
                'label' => $type->name,
                'count' => $themes->filter(fn (Theme $t) => $t->supportsEventType($type->key))->count(),
            ])
            ->filter(fn (array $facet) => $facet['count'] > 0)
            ->values();

        $tiers = collect(ThemeTier::cases())
            ->map(fn (ThemeTier $tier) => [
                'value' => $tier->value,
                'label' => $tier->label(),
                'count' => $themes->where('tier', $tier)->count(),
            ])
            ->filter(fn (array $facet) => $facet['count'] > 0)
            ->values();

        return [
            'categories' => $categories,
            'event_types' => $eventTypes,
            'tiers' => $tiers,
        ];
    }
}
