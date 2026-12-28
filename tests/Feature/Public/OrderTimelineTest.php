<?php

declare(strict_types=1);

use App\Enums\ActorType;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\User;
use App\Services\Order\OrderTimeline;
use App\Services\Order\TransitionOrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->order = Order::factory()->create(['status' => OrderStatus::Inquiry]);
    $this->order->client->forceFill(['phone' => '6281234567890'])->save();
});

/** Catat satu peristiwa langsung, dengan waktu yang ditentukan. */
function peristiwa(Order $order, OrderStatus $ke, ActorType $oleh, array $lain = []): OrderEvent
{
    $event = OrderEvent::create([
        'order_id' => $order->id,
        'from_status' => null,
        'to_status' => $ke,
        'actor_type' => $oleh,
        ...$lain,
    ]);

    if (isset($lain['created_at'])) {
        $event->forceFill(['created_at' => $lain['created_at']])->save();
    }

    return $event->refresh();
}

/** Buka halaman cek pesanan sebagai customer. */
function lacak(Order $order)
{
    return test()->post(route('order.track.lookup'), [
        'code' => $order->code,
        'phone' => '081234567890',
    ]);
}

// ------------------------------------------------------------- isi linimasa

it('menampilkan riwayat status pesanan', function () {
    peristiwa($this->order, OrderStatus::Inquiry, ActorType::Client);
    peristiwa($this->order, OrderStatus::Paid, ActorType::Admin);

    lacak($this->order)->assertInertia(fn (Assert $page) => $page
        ->has('order.timeline', 2)
        ->where('order.timeline.0.label', 'Pesanan masuk')
        ->where('order.timeline.1.label', 'Pembayaran diterima'));
});

it('mengurutkan dari yang paling lama', function () {
    // Dibaca sebagai cerita kemajuan, dan status terakhir jatuh di ujung.
    peristiwa($this->order, OrderStatus::Paid, ActorType::Admin, [
        'created_at' => now()->subDay(),
    ]);
    peristiwa($this->order, OrderStatus::WaitingData, ActorType::Admin, [
        'created_at' => now(),
    ]);

    lacak($this->order)->assertInertia(fn (Assert $page) => $page
        ->where('order.timeline.0.status', 'paid')
        ->where('order.timeline.1.status', 'waiting_data'));
});

it('tetap urut untuk dua peristiwa pada detik yang sama', function () {
    /*
     * Transisi beruntun dalam satu permintaan bisa punya created_at yang
     * sama persis; tanpa urutan kedua, linimasa bisa terbalik.
     */
    $waktu = now();
    peristiwa($this->order, OrderStatus::Paid, ActorType::Admin, ['created_at' => $waktu]);
    peristiwa($this->order, OrderStatus::WaitingData, ActorType::Admin, ['created_at' => $waktu]);

    lacak($this->order)->assertInertia(fn (Assert $page) => $page
        ->where('order.timeline.0.status', 'paid')
        ->where('order.timeline.1.status', 'waiting_data'));
});

it('menyebut siapa yang memicu tiap langkah', function () {
    peristiwa($this->order, OrderStatus::Inquiry, ActorType::Client);
    peristiwa($this->order, OrderStatus::Paid, ActorType::Admin);
    peristiwa($this->order, OrderStatus::Expired, ActorType::System);

    lacak($this->order)->assertInertia(fn (Assert $page) => $page
        ->where('order.timeline.0.by', 'Anda')
        ->where('order.timeline.1.by', 'Tim UndanganKu')
        ->where('order.timeline.2.by', 'Otomatis'));
});

it('kosong untuk pesanan yang belum punya riwayat', function () {
    lacak($this->order)->assertInertia(fn (Assert $page) => $page->has('order.timeline', 0));
});

it('menampilkan langkah mundur apa adanya', function () {
    // Revisi adalah bagian jujur dari prosesnya; menyembunyikannya
    // membuat customer bertanya-tanya kenapa tanggalnya meleset.
    peristiwa($this->order, OrderStatus::InReview, ActorType::Admin);
    peristiwa($this->order, OrderStatus::InProgress, ActorType::Admin);

    lacak($this->order)->assertInertia(fn (Assert $page) => $page->has('order.timeline', 2));
});

// --------------------------------------------------------- yang tidak boleh keluar

it('tidak pernah mengirim catatan admin', function () {
    /*
     * `note` adalah tulisan internal: alasan pembatalan apa adanya,
     * "susah dihubungi", dan sejenisnya. Tidak ada satu pun yang
     * ditujukan ke mata customer.
     */
    peristiwa($this->order, OrderStatus::Cancelled, ActorType::Admin, [
        'note' => 'Nomor customer tidak aktif, diduga iseng',
    ]);

    $res = lacak($this->order);

    $res->assertDontSee('tidak aktif')->assertDontSee('iseng');
    $res->assertInertia(fn (Assert $page) => $page->missing('order.timeline.0.note'));
});

it('tidak pernah mengirim payload meta', function () {
    peristiwa($this->order, OrderStatus::InProgress, ActorType::Admin, [
        'meta' => ['revisi' => ['Ganti foto cover', 'Typo nama mempelai']],
    ]);

    $res = lacak($this->order);

    $res->assertDontSee('Typo nama mempelai');
    $res->assertInertia(fn (Assert $page) => $page->missing('order.timeline.0.meta'));
});

it('tidak pernah menyebut nama petugas', function () {
    // Customer tidak mengenal siapa pun di tim, dan menyebut nama staf
    // di halaman publik memindahkan tanggung jawab tim ke satu orang.
    $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Rina Kusuma']);
    peristiwa($this->order, OrderStatus::Paid, ActorType::Admin, ['actor_id' => $admin->id]);

    $res = lacak($this->order);

    $res->assertDontSee('Rina Kusuma');
    $res->assertInertia(fn (Assert $page) => $page
        ->missing('order.timeline.0.actor_id')
        ->where('order.timeline.0.by', 'Tim UndanganKu'));
});

it('hanya mengirim empat kolom per langkah', function () {
    // Penjaga: kolom baru di order_events tidak boleh ikut terbawa ke
    // halaman publik tanpa seseorang memutuskannya.
    peristiwa($this->order, OrderStatus::Paid, ActorType::Admin, ['note' => 'rahasia']);

    lacak($this->order)->assertInertia(fn (Assert $page) => $page
        ->has('order.timeline.0', fn (Assert $item) => $item
            ->hasAll(['status', 'label', 'by', 'at'])
            ->etc()
            ->missing('note')
            ->missing('meta')
            ->missing('actor_id')
            ->missing('from_status')));
});

it('tidak membocorkan riwayat lewat nomor yang salah', function () {
    peristiwa($this->order, OrderStatus::Paid, ActorType::Admin);

    test()->post(route('order.track.lookup'), [
        'code' => $this->order->code,
        'phone' => '089999999999',
    ])->assertInertia(fn (Assert $page) => $page->where('order', null));
});

// ------------------------------------------------------------- lewat jalur asli

it('tercatat lewat perpindahan status yang sebenarnya', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $transisi = app(TransitionOrderStatus::class);

    $transisi->handle($this->order, OrderStatus::Paid, $admin, 'catatan internal');
    $transisi->handle($this->order->refresh(), OrderStatus::WaitingData, $admin);

    $res = lacak($this->order->refresh());

    $res->assertDontSee('catatan internal');
    $res->assertInertia(fn (Assert $page) => $page
        ->has('order.timeline', 2)
        ->where('order.timeline.1.label', 'Menunggu data'));
});

it('mencatat langkah customer sebagai langkah Anda', function () {
    // Pengiriman data dari portal dicatat tanpa admin.
    app(TransitionOrderStatus::class)->handle($this->order, OrderStatus::Paid);

    expect(app(OrderTimeline::class)->forClient($this->order->refresh())[0]['by'])->toBe('Anda');
});
