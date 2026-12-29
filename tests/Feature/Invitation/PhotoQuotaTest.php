<?php

declare(strict_types=1);

use App\Enums\MediaCollection;

/*
 * Kuota foto sempat punya dua sumber aturan yang saling bertentangan:
 * enum ini bilang sampul ikut dihitung, sementara kedua controller
 * unggahan menuliskan sendiri `$collection !== Gallery` dan hanya
 * menghitung galeri. Yang hidup adalah controller-nya, jadi enum inilah
 * yang keliru — dan tidak ada yang pernah tahu karena enum ini nol
 * pemanggil sampai pengukuran cakupan menemukannya 0%.
 *
 * Sekarang satu sumber: kedua controller memanggil ke sini.
 */

it('hanya menghitung galeri terhadap kuota foto', function (): void {
    expect(MediaCollection::Gallery->countsTowardPhotoQuota())->toBeTrue();
});

/*
 * Sampul bagian dari susunan tema, bukan jatah yang dibelanjakan:
 * setiap undangan punya tepat satu. Menghitungnya membuat paket Basic
 * berarti lima foto galeri, bukan enam seperti yang tertulis.
 */
it('tidak menghitung sampul, musik, QRIS, ornamen, dan gambar pratinjau', function (MediaCollection $collection): void {
    expect($collection->countsTowardPhotoQuota())->toBeFalse();
})->with([
    'sampul' => MediaCollection::Cover,
    'musik' => MediaCollection::Music,
    'QRIS' => MediaCollection::Qris,
    'ornamen' => MediaCollection::Ornament,
    'pratinjau' => MediaCollection::Og,
]);

/*
 * Kalau koleksi baru ditambahkan nanti, ia ikut terhitung atau tidak
 * harus jadi keputusan sadar — bukan akibat sampingan dari urutan
 * penulisan case.
 */
it('menyebut setiap koleksi yang ada secara sadar', function (): void {
    expect(array_map(
        fn (MediaCollection $c): string => $c->value,
        array_values(array_filter(
            MediaCollection::cases(),
            fn (MediaCollection $c): bool => $c->countsTowardPhotoQuota(),
        )),
    ))->toBe(['gallery']);
});
