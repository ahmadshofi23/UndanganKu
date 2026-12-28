<?php

declare(strict_types=1);

use App\Models\Invitation;
use App\Models\InvitationExtension;
use App\Models\Order;
use App\Models\PaymentRecord;
use App\Models\User;
use App\Services\Invitation\ExtendInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    // Admin: memperpanjang menggeser tanggal mati dan menyentuh uang,
    // jadi policy-nya sengaja tidak memberikannya ke editor.
    $this->petugas = User::factory()->admin()->create();
    $this->pesanan = Order::factory()->create();
    $this->undangan = Invitation::where('slug', 'sage-arch')->firstOrFail();
    $this->undangan->forceFill(['order_id' => $this->pesanan->id])->save();
});

function perpanjang(?string $expiresAt, int $hari): Invitation
{
    $inv = test()->undangan;
    $inv->forceFill(['expires_at' => $expiresAt])->save();

    app(ExtendInvitation::class)->handle($inv, $hari, test()->petugas);

    return $inv->fresh();
}

// ------------------------------------------------------ dari kapan dihitung

it('menambah ke sisa masa aktif yang masih berjalan', function () {
    // Perpanjangan tidak boleh memotong sisa yang sudah dibayar.
    $akhir = now()->addDays(40);

    $inv = perpanjang($akhir->toDateTimeString(), 30);

    expect($inv->expires_at->toDateString())
        ->toBe($akhir->copy()->addDays(30)->toDateString());
});

it('menghitung dari hari ini kalau masa aktifnya sudah lewat', function () {
    /*
     * Ini intinya. Menjumlahkan begitu saja ke expires_at lama membuat
     * pelanggan yang terlambat sebulan membayar 30 hari dan undangannya
     * tetap mati — atau hidup hanya beberapa hari.
     */
    perpanjang(now()->subDays(45)->toDateTimeString(), 30);

    expect($this->undangan->fresh()->expires_at->toDateString())
        ->toBe(now()->addDays(30)->toDateString());
});

it('menghidupkan kembali undangan yang sudah mati', function () {
    perpanjang(now()->subDay()->toDateTimeString(), 30);

    expect($this->undangan->fresh()->isExpired())->toBeFalse();
});

it('menghitung dari hari ini kalau belum pernah punya tanggal mati', function () {
    perpanjang(null, 90);

    expect($this->undangan->fresh()->expires_at->toDateString())
        ->toBe(now()->addDays(90)->toDateString());
});

// --------------------------------------------------------------- jejaknya

it('mencatat keadaan sebelum dan sesudah', function () {
    /*
     * Tanpa ini tidak ada cara menjawab "saya bayar untuk setahun,
     * kenapa mati bulan depan?".
     */
    $lama = now()->addDays(10);
    perpanjang($lama->toDateTimeString(), 365);

    $jejak = InvitationExtension::where('invitation_id', $this->undangan->id)->sole();

    expect($jejak->days)->toBe(365)
        ->and($jejak->from_expires_at->toDateString())->toBe($lama->toDateString())
        ->and($jejak->to_expires_at->toDateString())->toBe($lama->copy()->addDays(365)->toDateString())
        ->and($jejak->extended_by)->toBe($this->petugas->id);
});

it('mencatat kekosongan tanggal lama apa adanya', function () {
    perpanjang(null, 30);

    expect(InvitationExtension::sole()->from_expires_at)->toBeNull();
});

it('menyimpan tiap perpanjangan sebagai baris sendiri', function () {
    perpanjang(now()->addDays(5)->toDateTimeString(), 30);
    app(ExtendInvitation::class)->handle($this->undangan->fresh(), 60, $this->petugas);

    expect(InvitationExtension::where('invitation_id', $this->undangan->id)->count())->toBe(2);
});

// ----------------------------------------------------------- lewat halaman

function kirimPerpanjangan(array $data = [])
{
    return test()->actingAs(test()->petugas)
        ->post(route('admin.orders.extend', test()->pesanan->code), [...['days' => 30], ...$data]);
}

it('memperpanjang lewat halaman pesanan', function () {
    $this->undangan->forceFill(['expires_at' => now()->addDays(10)])->save();

    kirimPerpanjangan(['note' => 'Diperpanjang sesuai kesepakatan'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($this->undangan->fresh()->expires_at->toDateString())
        ->toBe(now()->addDays(40)->toDateString())
        ->and(InvitationExtension::sole()->note)->toBe('Diperpanjang sesuai kesepakatan');
});

it('mencatat pembayaran bersama perpanjangan', function () {
    kirimPerpanjangan(['amount' => 150000, 'method' => 'transfer', 'paid_at' => now()->toDateString()])
        ->assertSessionHasNoErrors();

    $bayar = PaymentRecord::where('order_id', $this->pesanan->id)->sole();

    expect($bayar->amount)->toBe(150000)
        ->and(InvitationExtension::sole()->payment_record_id)->toBe($bayar->id);
});

it('menerima perpanjangan tanpa pembayaran', function () {
    // Perpanjangan karena itikad baik tetap harus tercatat.
    kirimPerpanjangan()->assertSessionHasNoErrors();

    expect(InvitationExtension::sole()->payment_record_id)->toBeNull()
        ->and(PaymentRecord::where('order_id', $this->pesanan->id)->count())->toBe(0);
});

it('menyimpan bukti transfer di disk privat', function () {
    Storage::fake('local');
    $berkas = UploadedFile::fake()->image('bukti.jpg');

    kirimPerpanjangan([
        'amount' => 150000, 'method' => 'transfer',
        'paid_at' => now()->toDateString(), 'proof' => $berkas,
    ])->assertSessionHasNoErrors();

    $jalur = PaymentRecord::sole()->proof_path;

    expect($jalur)->toStartWith("bukti/{$this->pesanan->id}/")
        ->and(Storage::disk('local')->exists($jalur))->toBeTrue();
});

it('menolak nominal tanpa metode dan tanggal', function () {
    kirimPerpanjangan(['amount' => 150000])
        ->assertSessionHasErrors(['method', 'paid_at']);

    expect(InvitationExtension::count())->toBe(0);
});

it('tidak memperpanjang apa pun kalau pembayarannya ditolak', function () {
    /*
     * Satu transaksi: perpanjangan yang lolos sementara pembayarannya
     * gagal berarti masa aktif bertambah tanpa jejak uangnya.
     */
    kirimPerpanjangan(['amount' => 150000, 'method' => 'transfer', 'paid_at' => now()->addWeek()->toDateString()])
        ->assertSessionHasErrors('paid_at');

    expect(InvitationExtension::count())->toBe(0)
        ->and(PaymentRecord::count())->toBe(0);
});

it('menolak jumlah hari di luar batas', function () {
    kirimPerpanjangan(['days' => 0])->assertSessionHasErrors('days');
    kirimPerpanjangan(['days' => 4000])->assertSessionHasErrors('days');
});

it('menolak pesanan yang belum punya undangan', function () {
    $kosong = Order::factory()->create();

    $this->actingAs($this->petugas)
        ->post(route('admin.orders.extend', $kosong->code), ['days' => 30])
        ->assertSessionHasErrors('days');
});

it('menolak editor memperpanjang', function () {
    $editor = User::factory()->create();

    $this->actingAs($editor)
        ->post(route('admin.orders.extend', $this->pesanan->code), ['days' => 30])
        ->assertForbidden();

    expect(InvitationExtension::count())->toBe(0);
});

it('menolak pengguna tak masuk', function () {
    $this->post(route('admin.orders.extend', $this->pesanan->code), ['days' => 30])
        ->assertRedirect(route('login'));

    expect(InvitationExtension::count())->toBe(0);
});
