<?php

declare(strict_types=1);

use App\Enums\MediaCollection;
use App\Models\Invitation;
use App\Models\InvitationMedia;
use App\Models\InvitationVisit;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->undangan = Invitation::where('slug', 'sage-arch')->firstOrFail();
    InvitationVisit::query()->delete();
});

function kunjunganUmur(Invitation $undangan, int $umurHari): InvitationVisit
{
    $v = InvitationVisit::factory()->for($undangan)->create();
    // created_at tidak mass-assignable.
    $v->forceFill(['created_at' => now()->subDays($umurHari)])->save();

    return $v;
}

function undanganTerhapus(int $umurHari): Invitation
{
    $inv = Invitation::factory()->create();
    $inv->delete();
    $inv->forceFill(['deleted_at' => now()->subDays($umurHari)])->save();

    return $inv;
}

// ------------------------------------------------------- kunjungan lama

it('memangkas kunjungan yang lebih tua dari ambang', function () {
    kunjunganUmur($this->undangan, 120);
    kunjunganUmur($this->undangan, 91);
    $baru = kunjunganUmur($this->undangan, 89);

    $this->artisan('undanganku:pangkas')->assertSuccessful();

    expect(InvitationVisit::pluck('id')->all())->toBe([$baru->id]);
});

it('mengikuti ambang dari konfigurasi', function () {
    config()->set('undanganku.retention.visits_days', 7);
    kunjunganUmur($this->undangan, 10);
    $baru = kunjunganUmur($this->undangan, 3);

    $this->artisan('undanganku:pangkas')->assertSuccessful();

    expect(InvitationVisit::pluck('id')->all())->toBe([$baru->id]);
});

it('tidak mengurangi penghitung kunjungan undangan', function () {
    /*
     * view_count adalah total sepanjang masa yang dilihat customer.
     * Memangkas riwayat tidak berarti kunjungannya tidak pernah terjadi —
     * inilah sebabnya analitik membaca penghitung, bukan jumlah baris.
     */
    $this->undangan->forceFill(['view_count' => 500])->save();
    kunjunganUmur($this->undangan, 120);

    $this->artisan('undanganku:pangkas')->assertSuccessful();

    expect($this->undangan->fresh()->view_count)->toBe(500);
});

it('tidak menghapus apa pun saat dry run', function () {
    kunjunganUmur($this->undangan, 120);
    $inv = undanganTerhapus(45);

    $this->artisan('undanganku:pangkas', ['--dry-run' => true])->assertSuccessful();

    expect(InvitationVisit::count())->toBe(1)
        ->and(Invitation::withTrashed()->find($inv->id))->not->toBeNull();
});

// --------------------------------------------- undangan yang dihapus

it('mempermanenkan undangan yang melewati ambang', function () {
    $lama = undanganTerhapus(45);
    $baru = undanganTerhapus(10);

    $this->artisan('undanganku:pangkas')->assertSuccessful();

    expect(Invitation::withTrashed()->find($lama->id))->toBeNull()
        ->and(Invitation::withTrashed()->find($baru->id))->not->toBeNull();
});

it('tidak menyentuh undangan yang masih aktif', function () {
    $this->artisan('undanganku:pangkas')->assertSuccessful();

    expect($this->undangan->fresh())->not->toBeNull();
});

it('menghapus berkas media milik undangan itu', function () {
    Storage::fake('public');
    Storage::disk('public')->put('undangan/9/foto.jpg', 'x');
    Storage::disk('public')->put('undangan/9/foto-400.webp', 'x');

    $inv = undanganTerhapus(45);
    InvitationMedia::factory()->for($inv)->create([
        'disk' => 'public',
        'collection' => MediaCollection::Gallery,
        'path' => 'undangan/9/foto.jpg',
        'variants' => ['400' => 'undangan/9/foto-400.webp'],
    ]);

    $this->artisan('undanganku:pangkas')->assertSuccessful();

    Storage::disk('public')->assertMissing('undangan/9/foto.jpg');
    Storage::disk('public')->assertMissing('undangan/9/foto-400.webp');
});

it('tidak menghapus berkas yang dipakai undangan lain', function () {
    /*
     * Data demo memakai berkas bersama di bawah demo/. Menghapusnya
     * karena satu undangan dibuang akan membuat undangan lain kehilangan
     * gambarnya, dan itu tidak bisa dibatalkan.
     */
    Storage::fake('public');
    Storage::disk('public')->put('demo/bersama.jpg', 'x');

    $inv = undanganTerhapus(45);
    InvitationMedia::factory()->for($inv)->create([
        'disk' => 'public',
        'collection' => MediaCollection::Gallery,
        'path' => 'demo/bersama.jpg',
        'variants' => [],
    ]);
    InvitationMedia::factory()->for($this->undangan)->create([
        'disk' => 'public',
        'collection' => MediaCollection::Gallery,
        'path' => 'demo/bersama.jpg',
        'variants' => [],
    ]);

    $this->artisan('undanganku:pangkas')->assertSuccessful();

    Storage::disk('public')->assertExists('demo/bersama.jpg');
    expect(Invitation::withTrashed()->find($inv->id))->toBeNull();
});

it('menyisakan pesanan saat undangannya dipermanenkan', function () {
    // orders.invitation_id SET NULL, bukan CASCADE: catatan pesanan dan
    // riwayatnya permanen menurut dokumen 12 §10.
    $inv = undanganTerhapus(45);
    $pesanan = Order::factory()->create(['invitation_id' => $inv->id]);

    $this->artisan('undanganku:pangkas')->assertSuccessful();

    expect(Order::find($pesanan->id))->not->toBeNull()
        ->and(Order::find($pesanan->id)->invitation_id)->toBeNull();
});
