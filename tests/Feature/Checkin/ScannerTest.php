<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Guest;
use App\Models\GuestCategory;
use App\Models\GuestCheckin;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use App\Services\Checkin\CheckinPin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

function pesananScan(bool $fitur = true): Order
{
    $invitation = Invitation::factory()->create();

    $order = Order::factory()->create([
        'invitation_id' => $invitation->id,
        'status' => OrderStatus::Published,
        'package_id' => Package::factory()->create([
            'features' => ['qr_checkin' => $fitur],
        ])->id,
    ]);

    $invitation->forceFill(['order_id' => $order->id])->save();

    return $order->fresh(['invitation', 'package']);
}

function berikanPin(Order $order): string
{
    return app(CheckinPin::class)->generate($order);
}

function masuk(Order $order, ?string $pin = null, string $nama = 'Rina'): void
{
    test()->post(route('scan.auth', $order), [
        'pin' => $pin ?? berikanPin($order),
        'name' => $nama,
    ]);
}

function tamuScan(Order $order, array $attrs = []): Guest
{
    return Guest::factory()->for($order->invitation)->create($attrs);
}

beforeEach(function () {
    RateLimiter::clear('scan-auth:order:'.($this->kode ?? ''));
});

// ------------------------------------------------------------- gerbang

it('menampilkan form PIN sebelum petugas masuk', function (): void {
    $order = pesananScan();

    $this->get(route('scan.show', $order))
        ->assertOk()
        ->assertSee('PIN acara')
        ->assertSee('Nama petugas');
});

it('tidak membocorkan daftar tamu sebelum PIN dimasukkan', function (): void {
    $order = pesananScan();
    $tamu = tamuScan($order, ['name' => 'Rahasia Sekali']);

    /*
     * Daftar tamu adalah isi utama halaman ini. Kalau ia ikut terkirim
     * sebelum PIN, PIN-nya tidak menjaga apa pun.
     */
    $this->get(route('scan.show', $order))
        ->assertDontSee('Rahasia Sekali')
        ->assertDontSee($tamu->token);
});

it('menolak pesanan yang paketnya tanpa check-in QR', function (): void {
    $order = pesananScan(fitur: false);

    $this->get(route('scan.show', $order))->assertNotFound();
});

it('menolak kode acara yang tidak ada', function (): void {
    $this->get('/scan/UK-TIDAKADA')->assertNotFound();
});

// ---------------------------------------------------------------- PIN

it('menerima PIN yang benar dan membuka daftar tamu', function (): void {
    $order = pesananScan();
    tamuScan($order, ['name' => 'Budi Santoso']);
    $pin = berikanPin($order);

    $this->post(route('scan.auth', $order), ['pin' => $pin, 'name' => 'Rina'])
        ->assertRedirect(route('scan.show', $order));

    $this->get(route('scan.show', $order))
        ->assertOk()
        ->assertSee('Budi Santoso')
        ->assertSee('Petugas: Rina');
});

it('menolak PIN yang salah', function (): void {
    $order = pesananScan();
    berikanPin($order);

    $this->post(route('scan.auth', $order), ['pin' => '000000', 'name' => 'Rina'])
        ->assertSessionHasErrors('pin');
});

it('menolak masuk ketika PIN belum pernah dibuat', function (): void {
    $order = pesananScan();

    $this->post(route('scan.auth', $order), ['pin' => '123456', 'name' => 'Rina'])
        ->assertSessionHasErrors('pin');
});

it('membatasi percobaan PIN per kode acara', function (): void {
    $order = pesananScan();
    berikanPin($order);

    // PIN hanya enam angka; yang membuatnya cukup adalah batas ini.
    for ($i = 0; $i < 10; $i++) {
        $this->post(route('scan.auth', $order), ['pin' => '000000', 'name' => 'Rina']);
    }

    $this->post(route('scan.auth', $order), ['pin' => '000000', 'name' => 'Rina'])
        ->assertStatus(429);
});

it('membuat PIN baru yang menggantikan yang lama', function (): void {
    $order = pesananScan();
    $lama = berikanPin($order);
    $baru = berikanPin($order->fresh());

    expect($baru)->not->toBe($lama);

    $this->post(route('scan.auth', $order), ['pin' => $lama, 'name' => 'Rina'])
        ->assertSessionHasErrors('pin');
});

it('menyimpan PIN terenkripsi, bukan sebagai teks biasa', function (): void {
    $order = pesananScan();
    $pin = berikanPin($order);

    $mentah = DB::table('orders')->where('id', $order->id)->value('checkin_pin');

    expect($mentah)->not->toBe($pin)
        ->and($mentah)->not->toContain($pin);
});

// ------------------------------------------------------------ check-in

it('mencatat kehadiran tamu', function (): void {
    $order = pesananScan();
    $tamu = tamuScan($order, ['name' => 'Budi', 'quota' => 2]);
    masuk($order);

    $this->postJson(route('scan.checkin', $order), [
        'token' => $tamu->token,
        'headcount' => 2,
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Budi')
        ->assertJsonPath('data.already_checked_in', false)
        ->assertJsonPath('data.headcount', 2)
        ->assertJsonPath('data.checked_in_by', 'Rina');

    expect(GuestCheckin::where('guest_id', $tamu->id)->count())->toBe(1);
});

it('mengembalikan keterangan tamu supaya petugas bisa memverifikasi', function (): void {
    $order = pesananScan();
    $kategori = GuestCategory::factory()->for($order->invitation)->create(['name' => 'Keluarga']);
    $tamu = tamuScan($order, [
        'name' => 'Ibu Siti',
        'category_id' => $kategori->id,
        'table_number' => 'A-12',
        'is_vip' => true,
    ]);
    masuk($order);

    $this->postJson(route('scan.checkin', $order), ['token' => $tamu->token, 'headcount' => 1])
        ->assertJsonPath('data.category', 'Keluarga')
        ->assertJsonPath('data.table_number', 'A-12')
        ->assertJsonPath('data.is_vip', true);
});

it('tidak menolak tamu yang sudah pernah check-in', function (): void {
    $order = pesananScan();
    $tamu = tamuScan($order);
    masuk($order);

    $this->postJson(route('scan.checkin', $order), ['token' => $tamu->token, 'headcount' => 1]);

    // Petugas yang memutuskan, bukan sistem (dokumen 04 §6).
    $this->postJson(route('scan.checkin', $order), ['token' => $tamu->token, 'headcount' => 1])
        ->assertOk()
        ->assertJsonPath('data.already_checked_in', true);

    expect(GuestCheckin::where('guest_id', $tamu->id)->count())->toBe(1);
});

it('menaikkan jumlah orang ketika rombongan menyusul', function (): void {
    $order = pesananScan();
    $tamu = tamuScan($order, ['quota' => 4]);
    masuk($order);

    $this->postJson(route('scan.checkin', $order), ['token' => $tamu->token, 'headcount' => 2]);
    $this->postJson(route('scan.checkin', $order), ['token' => $tamu->token, 'headcount' => 4])
        ->assertJsonPath('data.headcount', 4);
});

it('tidak menurunkan jumlah orang karena kiriman ulang dari antrean luring', function (): void {
    $order = pesananScan();
    $tamu = tamuScan($order, ['quota' => 4]);
    masuk($order);

    $this->postJson(route('scan.checkin', $order), ['token' => $tamu->token, 'headcount' => 4]);

    /*
     * Antrean luring bisa mengirim ulang catatan lama setelah petugas
     * mengoreksi angkanya. Yang sudah dikoreksi tidak boleh mundur.
     */
    $this->postJson(route('scan.checkin', $order), ['token' => $tamu->token, 'headcount' => 2])
        ->assertJsonPath('data.headcount', 4);
});

it('menolak token tamu dari undangan lain', function (): void {
    $order = pesananScan();
    $lain = pesananScan();
    $tamuLain = tamuScan($lain);
    masuk($order);

    $this->postJson(route('scan.checkin', $order), ['token' => $tamuLain->token, 'headcount' => 1])
        ->assertNotFound();
});

it('menolak check-in tanpa sesi petugas', function (): void {
    $order = pesananScan();
    $tamu = tamuScan($order);

    $this->postJson(route('scan.checkin', $order), ['token' => $tamu->token, 'headcount' => 1])
        ->assertStatus(401);
});

it('mengakhiri sesi saat petugas keluar', function (): void {
    $order = pesananScan();
    $tamu = tamuScan($order);
    masuk($order);

    $this->post(route('scan.logout', $order));

    $this->postJson(route('scan.checkin', $order), ['token' => $tamu->token, 'headcount' => 1])
        ->assertStatus(401);
});

// --------------------------------------------------------- waktu luring

it('memakai waktu dari ponsel petugas untuk catatan luring', function (): void {
    $order = pesananScan();
    $tamu = tamuScan($order);

    // Petugas masuk kerja satu jam sebelum tamu ini datang.
    $this->travelTo(now()->subHour());
    masuk($order);
    $this->travelBack();

    /*
     * Tanpa ini, semua tamu yang datang saat sinyal mati tercatat masuk
     * pada detik sinyal pulih, dan garis waktu kedatangan jadi tak
     * berarti.
     */
    $waktu = now()->subMinutes(20);

    $this->postJson(route('scan.checkin', $order), [
        'token' => $tamu->token,
        'headcount' => 1,
        'at' => $waktu->toIso8601String(),
    ])->assertOk();

    expect(GuestCheckin::where('guest_id', $tamu->id)->value('checked_in_at'))
        ->toEqual($waktu->startOfSecond());
});

it('mengabaikan jam ponsel yang menunjuk ke masa depan', function (): void {
    $order = pesananScan();
    $tamu = tamuScan($order);
    masuk($order);

    $this->postJson(route('scan.checkin', $order), [
        'token' => $tamu->token,
        'headcount' => 1,
        'at' => now()->addHours(3)->toIso8601String(),
    ])->assertOk();

    // Jam yang ngawur tidak boleh ditulis sebagai waktu kedatangan.
    expect(GuestCheckin::where('guest_id', $tamu->id)->value('checked_in_at'))
        ->toBeBetween(now()->subMinute(), now()->addMinute());
});

it('mengabaikan waktu sebelum petugasnya masuk kerja', function (): void {
    $order = pesananScan();
    $tamu = tamuScan($order);
    masuk($order);

    $this->postJson(route('scan.checkin', $order), [
        'token' => $tamu->token,
        'headcount' => 1,
        'at' => now()->subDays(2)->toIso8601String(),
    ])->assertOk();

    expect(GuestCheckin::where('guest_id', $tamu->id)->value('checked_in_at'))
        ->toBeBetween(now()->subMinute(), now()->addMinute());
});

// ------------------------------------------------------------- rekap

it('memberikan rekap hadir kepada petugas', function (): void {
    $order = pesananScan();
    $a = tamuScan($order);
    tamuScan($order);
    masuk($order);

    $this->postJson(route('scan.checkin', $order), ['token' => $a->token, 'headcount' => 3]);

    $this->getJson(route('scan.recap', $order))
        ->assertOk()
        ->assertJsonPath('data.invited', 2)
        ->assertJsonPath('data.checked_in', 1)
        ->assertJsonPath('data.headcount', 3);
});

it('tidak memberikan rekap tanpa sesi petugas', function (): void {
    $order = pesananScan();

    $this->getJson(route('scan.recap', $order))->assertStatus(401);
});

// ------------------------------------------------------ service worker

it('menyajikan service worker dengan aset build yang sedang berjalan', function (): void {
    $res = $this->get(route('scan.worker'))->assertOk();

    expect($res->headers->get('Content-Type'))->toContain('javascript')
        // Pembaca QR cadangan harus ikut tersimpan: ponsel tanpa
        // BarcodeDetector tidak bisa memindai tanpanya.
        ->and($res->getContent())->toContain('jsQR');
});

// -------------------------------------------------------------- admin

it('memberi admin PIN yang bisa dibaca lagi', function (): void {
    $order = pesananScan();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->post(route('admin.orders.pin.store', $order))
        ->assertRedirect();

    /*
     * Dibaca lagi, bukan ditampilkan sekali. Admin perlu membacakannya ke
     * petugas kedua yang datang jam berikutnya, dan PIN yang hanya bisa
     * dibuat ulang akan mengeluarkan petugas yang sedang berjaga.
     */
    $props = $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->inertiaProps();

    expect($props['order']['checkin']['pin'])->toBe($order->fresh()->checkin_pin)
        ->and($props['order']['checkin']['url'])->toBe(route('scan.show', $order));
});

it('tidak menampilkan panel check-in untuk paket tanpa fitur itu', function (): void {
    $order = pesananScan(fitur: false);
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $props = $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->inertiaProps();

    expect($props['order']['checkin'])->toBeNull();
});

it('mematikan check-in ketika PIN dihapus', function (): void {
    $order = pesananScan();
    berikanPin($order);
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->delete(route('admin.orders.pin.destroy', $order));

    expect($order->fresh()->checkin_pin)->toBeNull();

    $this->post(route('scan.auth', $order), ['pin' => '123456', 'name' => 'Rina'])
        ->assertSessionHasErrors('pin');
});

it('tidak membuat PIN untuk paket tanpa fitur check-in', function (): void {
    $order = pesananScan(fitur: false);
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->post(route('admin.orders.pin.store', $order));

    expect($order->fresh()->checkin_pin)->toBeNull();
});
