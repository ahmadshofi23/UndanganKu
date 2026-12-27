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

it('tidak mengaktifkan section fase 4 yang belum dikerjakan', function () {
    $this->seed(SectionVariantSeeder::class);

    /*
     * Fase 4 dikerjakan satu section per satu, jadi yang dijaga bukan
     * nomor fasenya melainkan daftarnya: section yang partialnya belum
     * ditulis tidak boleh bisa dipasang admin di builder.
     */
    $aktif = SectionVariant::query()
        ->where('phase', 4)
        ->where('is_active', true)
        ->pluck('section_key')
        ->unique()
        ->sort()
        ->values();

    expect($aktif->all())->toBe(['qr_guest', 'seating']);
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
