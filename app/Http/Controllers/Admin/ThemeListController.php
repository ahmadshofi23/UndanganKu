<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ThemeStatus;
use App\Enums\ThemeTier;
use App\Http\Controllers\Controller;
use App\Models\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ThemeListController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $status = $request->string('status')->toString();

        $themes = Theme::query()
            ->withCount('invitations')
            ->with(['publishedVersion:id,theme_id,version,published_at'])
            ->when(
                ThemeStatus::tryFrom($status) !== null,
                fn ($query) => $query->where('status', $status),
                // Tema pensiun disembunyikan secara bawaan: undangan lama
                // tetap jalan, tapi daftarnya akan penuh arsip bila tidak.
                fn ($query) => $query->where('status', '!=', ThemeStatus::Retired),
            )
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Theme $theme): array => [
                'slug' => $theme->slug,
                'name' => $theme->name,
                'category' => $theme->category,
                'tier' => $theme->tier->value,
                'tierLabel' => $theme->tier->label(),
                'status' => $theme->status->value,
                'statusLabel' => $theme->status->label(),
                'thumbnail' => $theme->thumbnail_path
                    ? Storage::disk('public')->url($theme->thumbnail_path)
                    : null,
                'demoSlug' => $theme->demo_slug,
                // Dihitung lewat relasi, bukan kolom penghitung: angka yang
                // tidak ada yang memperbaruinya akan selalu nol.
                'usage' => $theme->invitations_count,
                'publishedVersion' => $theme->publishedVersion?->version,
                'eventTypes' => $theme->event_type_keys ?? [],
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/Themes/Index', [
            'themes' => $themes,
            'filter' => $status,
            'statuses' => collect(ThemeStatus::cases())
                ->map(fn (ThemeStatus $s): array => ['value' => $s->value, 'label' => $s->label()])
                ->all(),
            'tiers' => collect(ThemeTier::cases())
                ->map(fn (ThemeTier $t): array => ['value' => $t->value, 'label' => $t->label()])
                ->all(),
        ]);
    }
}
