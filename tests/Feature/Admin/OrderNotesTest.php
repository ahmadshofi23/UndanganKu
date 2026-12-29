<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->order = Order::factory()->create();
});

/*
 * Catatan internal admin: satu-satunya controller yang pengukuran
 * cakupan menemukan 0% — tidak ada satu test pun yang menyentuhnya.
 * Layarnya menyimpan otomatis tiap 800 ms, jadi kalau endpoint-nya
 * diam-diam menolak, yang mengetik tidak akan pernah tahu catatannya
 * hilang sampai halaman dimuat ulang.
 */
it('menyimpan catatan internal pesanan', function (): void {
    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.orders.notes', $this->order), [
            'admin_notes' => 'Minta revisi warna, sudah disepakati lewat WhatsApp.',
        ])->assertRedirect();

    expect($this->order->fresh()->admin_notes)
        ->toBe('Minta revisi warna, sudah disepakati lewat WhatsApp.');
});

it('mengosongkan catatan ketika dikirim kosong', function (): void {
    $this->order->forceFill(['admin_notes' => 'ada isinya'])->save();

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.orders.notes', $this->order), ['admin_notes' => null])
        ->assertRedirect();

    expect($this->order->fresh()->admin_notes)->toBeNull();
});

it('menolak catatan yang melebihi batas kolom', function (): void {
    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.orders.notes', $this->order), [
            'admin_notes' => str_repeat('a', 5001),
        ])->assertSessionHasErrors('admin_notes');

    expect($this->order->fresh()->admin_notes)->toBeNull();
});

it('menolak tamu yang belum masuk', function (): void {
    $this->patch(route('admin.orders.notes', $this->order), ['admin_notes' => 'bocor'])
        ->assertRedirect(route('login'));

    expect($this->order->fresh()->admin_notes)->toBeNull();
});

/*
 * Catatan ini milik admin. Teks bebas dari luar punya tempatnya
 * sendiri di jejak audit pesanan, bukan di kolom ini.
 */
it('tidak bisa ditulisi akun yang dinonaktifkan', function (): void {
    $this->actingAs(User::factory()->admin()->create(['is_active' => false]))
        ->patch(route('admin.orders.notes', $this->order), ['admin_notes' => 'bocor']);

    expect($this->order->fresh()->admin_notes)->toBeNull();
});
