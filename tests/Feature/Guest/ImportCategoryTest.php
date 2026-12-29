<?php

declare(strict_types=1);

use App\Models\GuestCategory;
use App\Models\Invitation;
use App\Services\Guest\GuestImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Kategori hanya lahir dari impor.
 *
 * Tidak ada rute, layar, atau perintah lain yang membuat GuestCategory.
 * Kalau impor membuang nama yang belum terdaftar, kolom kategori di
 * layar impor dan penyaring kategori di daftar tamu tidak akan pernah
 * terisi untuk pelanggan sungguhan — hanya untuk data demo.
 */
function barisKategori(string $nama, ?string $kategori): array
{
    return ['name' => $nama, 'phone' => null, 'quota' => 1, 'category' => $kategori];
}

it('membuat kategori yang belum ada dari kolom impor', function (): void {
    $undangan = Invitation::factory()->create();

    $hasil = app(GuestImporter::class)->import($undangan, [
        barisKategori('Rina', 'Keluarga'),
        barisKategori('Hendra', 'Kantor'),
    ]);

    expect($hasil['imported'])->toBe(2)
        ->and($hasil['categories_created'])->toEqual(['Keluarga', 'Kantor']);

    expect($undangan->guestCategories()->pluck('name')->sort()->values()->all())
        ->toEqual(['Kantor', 'Keluarga']);

    expect($undangan->guests()->where('name', 'Hendra')->first()->category->name)
        ->toBe('Kantor');
});

it('memakai kategori yang sudah ada, bukan membuat kembarannya', function (): void {
    $undangan = Invitation::factory()->create();
    $ada = GuestCategory::create([
        'invitation_id' => $undangan->id,
        'name' => 'Keluarga',
        'sort_order' => 1,
    ]);

    $hasil = app(GuestImporter::class)->import($undangan, [
        barisKategori('Rina', 'Keluarga'),
    ]);

    expect($hasil['categories_created'])->toBe([])
        ->and($undangan->guestCategories()->count())->toBe(1)
        ->and($undangan->guests()->first()->category_id)->toBe($ada->id);
});

/*
 * Spreadsheet manusia tidak konsisten huruf besar-kecilnya. Kalau
 * dicocokkan persis, satu kategori jadi tiga yang kelihatan kembar di
 * penyaring, dan tidak ada layar untuk menggabungkannya lagi.
 */
it('menyamakan kategori yang beda huruf besar-kecilnya', function (): void {
    $undangan = Invitation::factory()->create();

    $hasil = app(GuestImporter::class)->import($undangan, [
        barisKategori('Rina', 'Keluarga'),
        barisKategori('Budi', 'KELUARGA'),
        barisKategori('Sari', 'keluarga'),
    ]);

    expect($hasil['categories_created'])->toEqual(['Keluarga'])
        ->and($undangan->guestCategories()->count())->toBe(1);

    expect($undangan->guests()->pluck('category_id')->unique())->toHaveCount(1);
});

it('tidak membuat kategori dari sel kosong', function (): void {
    $undangan = Invitation::factory()->create();

    $hasil = app(GuestImporter::class)->import($undangan, [
        barisKategori('Rina', null),
        barisKategori('Budi', '   '),
    ]);

    expect($hasil['categories_created'])->toBe([])
        ->and($undangan->guestCategories()->count())->toBe(0)
        ->and($undangan->guests()->pluck('category_id')->filter())->toBeEmpty();
});

/*
 * Dropdown "Kategori untuk semua baris" adalah keputusan admin yang
 * sudah diambil di layar; kolom di berkas tidak boleh membatalkannya.
 */
it('mendahulukan kategori pilihan admin daripada kolom berkas', function (): void {
    $undangan = Invitation::factory()->create();
    $pilihan = GuestCategory::create([
        'invitation_id' => $undangan->id,
        'name' => 'Undangan Resepsi',
        'sort_order' => 1,
    ]);

    $hasil = app(GuestImporter::class)->import($undangan, [
        barisKategori('Rina', 'Kantor'),
    ], $pilihan->id);

    expect($hasil['categories_created'])->toBe([])
        ->and($undangan->guestCategories()->count())->toBe(1)
        ->and($undangan->guests()->first()->category_id)->toBe($pilihan->id);
});

it('memotong nama kategori yang melewati batas kolom', function (): void {
    $undangan = Invitation::factory()->create();
    $panjang = str_repeat('a', 80);

    app(GuestImporter::class)->import($undangan, [barisKategori('Rina', $panjang)]);

    expect($undangan->guestCategories()->first()->name)->toHaveLength(60);
});

it('menyebutkan kategori baru dalam catatan untuk admin', function (): void {
    expect(GuestImporter::catatanKategori([]))->toBeNull();
    expect(GuestImporter::catatanKategori(['Kantor', 'Teman']))
        ->toBe('Kategori baru dibuat: Kantor, Teman.');
});
