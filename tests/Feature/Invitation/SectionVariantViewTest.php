<?php

declare(strict_types=1);

use App\Models\SectionVariant;
use Database\Seeders\SectionVariantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;

uses(RefreshDatabase::class);

it('punya partial Blade untuk setiap varian yang aktif', function () {
    $this->seed(SectionVariantSeeder::class);

    $missing = SectionVariant::query()
        ->where('is_active', true)
        ->get()
        ->reject(fn (SectionVariant $variant) => View::exists($variant->viewPath()))
        ->map(fn (SectionVariant $variant) => $variant->viewPath())
        ->values()
        ->all();

    // Varian aktif tanpa partial akan melempar saat undangan dirender, dan
    // yang melihatnya adalah tamu, bukan kita.
    expect($missing)->toBe([]);
});

it('tidak mengaktifkan varian fase yang partialnya belum ditulis', function () {
    $this->seed(SectionVariantSeeder::class);

    $phases = SectionVariant::query()->where('is_active', true)->pluck('phase')->unique()->sort()->values();

    expect($phases->all())->toBe([1, 2]);
});

it('mengaktifkan seluruh section fase 2 yang dirancang dokumen 06', function () {
    $this->seed(SectionVariantSeeder::class);

    $sections = SectionVariant::query()
        ->where('phase', 2)
        ->where('is_active', true)
        ->pluck('section_key')
        ->unique()
        ->sort()
        ->values()
        ->all();

    expect($sections)->toBe([
        'dresscode',
        'instagram_filter',
        'livestream',
        'particles',
        'protocol',
        'story',
        'turut_mengundang',
        'video',
    ]);
});
