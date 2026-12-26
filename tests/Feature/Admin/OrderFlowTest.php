<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\Order\TransitionOrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('menolak transisi yang tidak sah', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Inquiry]);

    expect(fn () => app(TransitionOrderStatus::class)
        ->handle($order, OrderStatus::Published, User::factory()->create()))
        ->toThrow(RuntimeException::class);

    expect($order->fresh()->status)->toBe(OrderStatus::Inquiry);
});

it('mencatat setiap perpindahan status ke linimasa', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Inquiry]);
    $user = User::factory()->create();

    app(TransitionOrderStatus::class)->handle($order, OrderStatus::Paid, $user, 'Transfer masuk');

    $event = $order->events()->latest('id')->first();

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($event->from_status)->toBe(OrderStatus::Inquiry)
        ->and($event->to_status)->toBe(OrderStatus::Paid)
        ->and($event->note)->toBe('Transfer masuk')
        ->and($event->actor_id)->toBe($user->id);
});

it('mewajibkan alasan saat membatalkan', function () {
    $order = Order::factory()->create(['status' => OrderStatus::WaitingData]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.orders.status', $order), ['status' => 'cancelled'])
        ->assertSessionHasErrors('note');

    expect($order->fresh()->status)->toBe(OrderStatus::WaitingData);
});

it('menyimpan alasan pembatalan di kolomnya sendiri', function () {
    $order = Order::factory()->create(['status' => OrderStatus::WaitingData]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.orders.status', $order), [
            'status' => 'cancelled',
            'note' => 'Customer berubah pikiran',
        ])
        ->assertRedirect();

    expect($order->fresh()->cancelled_reason)->toBe('Customer berubah pikiran');
});

it('melarang editor membatalkan pesanan', function () {
    $order = Order::factory()->create(['status' => OrderStatus::WaitingData]);

    $this->actingAs(User::factory()->create())
        ->post(route('admin.orders.status', $order), ['status' => 'cancelled', 'note' => 'Coba batalkan'])
        ->assertForbidden();

    expect($order->fresh()->status)->toBe(OrderStatus::WaitingData);
});

it('melarang editor mencatat pembayaran', function () {
    $order = Order::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.orders.payment', $order), [
            'amount' => 100000,
            'method' => 'transfer',
            'paid_at' => now()->toDateString(),
        ])
        ->assertForbidden();

    expect($order->payments()->count())->toBe(0);
});

it('menolak tanggal bayar di masa depan', function () {
    $order = Order::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.orders.payment', $order), [
            'amount' => 100000,
            'method' => 'transfer',
            'paid_at' => now()->addDay()->toDateString(),
        ])
        ->assertSessionHasErrors('paid_at');
});

it('menyimpan bukti transfer di disk privat', function () {
    Storage::fake('local');

    $order = Order::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.orders.payment', $order), [
            'amount' => 250000,
            'method' => 'transfer',
            'paid_at' => now()->toDateString(),
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])
        ->assertRedirect();

    $payment = $order->payments()->latest('id')->first();

    // Bukti transfer memuat nama dan nomor rekening customer, jadi tidak
    // boleh berada di disk publik.
    expect($payment->proof_path)->not->toBeNull();
    Storage::disk('local')->assertExists($payment->proof_path);
});

it('papan kanban hanya menawarkan transisi yang sah', function () {
    Order::factory()->create(['status' => OrderStatus::Inquiry]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.orders.index'))
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Orders/Board')
            ->where('columns.0.cards.0.allowed', fn ($allowed) => collect($allowed)
                ->pluck('value')
                ->every(fn (string $value) => OrderStatus::Inquiry
                    ->canTransitionTo(OrderStatus::from($value)))));
});

it('menghitung sisa hari menuju acara sebagai angka positif', function () {
    $akanDatang = Order::factory()->create(['event_date' => now()->addDays(10)->toDateString()]);
    $sudahLewat = Order::factory()->create(['event_date' => now()->subDays(3)->toDateString()]);
    $hariIni = Order::factory()->create(['event_date' => now()->toDateString()]);

    // Arah selisih mudah terbalik, dan kalau terbalik setiap acara mendatang
    // tampak "sudah lewat" sekaligus mendesak di papan kanban.
    expect($akanDatang->daysToEvent())->toBe(10)
        ->and($sudahLewat->daysToEvent())->toBe(-3)
        ->and($hariIni->daysToEvent())->toBe(0);
});

it('menandai urgensi dari jarak ke acara', function () {
    Order::factory()->create(['status' => OrderStatus::InProgress, 'event_date' => now()->addDays(3)->toDateString()]);
    Order::factory()->create(['status' => OrderStatus::InProgress, 'event_date' => now()->addDays(100)->toDateString()]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.orders.index'))
        ->assertInertia(fn ($page) => $page->where('columns', function ($columns) {
            $cards = collect($columns)->flatMap(fn ($column) => $column['cards'])->keyBy('days_left');

            return $cards[3]['urgency'] === 'danger' && $cards[100]['urgency'] === 'normal';
        }));
});
