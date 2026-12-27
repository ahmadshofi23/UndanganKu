<?php

declare(strict_types=1);

use App\Models\Invitation;
use App\Models\Order;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('menolak dua pesanan memiliki undangan yang sama', function (): void {
    $undangan = Invitation::factory()->create();
    Order::factory()->create(['invitation_id' => $undangan->id]);

    expect(fn () => Order::factory()->create(['invitation_id' => $undangan->id]))
        ->toThrow(QueryException::class);
});

it('menolak dua undangan memiliki pesanan yang sama', function (): void {
    $pesanan = Order::factory()->create(['invitation_id' => null]);
    Invitation::factory()->create(['order_id' => $pesanan->id]);

    expect(fn () => Invitation::factory()->create(['order_id' => $pesanan->id]))
        ->toThrow(QueryException::class);
});

it('membiarkan banyak pesanan tanpa undangan', function (): void {
    Order::factory()->count(3)->create(['invitation_id' => null]);

    expect(Order::whereNull('invitation_id')->count())->toBe(3);
});

it('membiarkan banyak undangan tanpa pesanan', function (): void {
    Invitation::factory()->count(3)->create(['order_id' => null]);

    expect(Invitation::whereNull('order_id')->count())->toBe(3);
});

it('tetap menyelaraskan kedua sisi saat pesanan disimpan', function (): void {
    $undangan = Invitation::factory()->create(['order_id' => null]);
    $pesanan = Order::factory()->create(['invitation_id' => $undangan->id]);

    expect($undangan->refresh()->order_id)->toBe($pesanan->id);
});

it('tetap menyelaraskan kedua sisi saat undangan disimpan', function (): void {
    $pesanan = Order::factory()->create(['invitation_id' => null]);
    $undangan = Invitation::factory()->create(['order_id' => $pesanan->id]);

    expect($pesanan->refresh()->invitation_id)->toBe($undangan->id);
});
