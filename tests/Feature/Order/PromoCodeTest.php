<?php

declare(strict_types=1);

use App\Enums\PromoType;
use App\Models\Order;
use App\Models\Package;
use App\Models\PromoCode;
use App\Services\Order\CreateOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->package = Package::where('slug', 'basic')->firstOrFail();
});

/** Satu pemesanan lewat jalur yang sama dengan formulir publik. */
function pesanDenganPromo(?string $kode, int $n = 1): Order
{
    return app(CreateOrder::class)->handle([
        'client_name' => "Pemesan {$n}",
        'phone' => '62812000'.str_pad((string) $n, 5, '0', STR_PAD_LEFT),
        'event_type' => 'wedding',
        'party_a_nickname' => 'Erna',
        'party_b_nickname' => 'Dimas',
        'event_date' => now()->addMonths(6)->toDateString(),
        'package_slug' => 'basic',
        'requested_slug' => "erna-dimas-{$n}",
        'promo_code' => $kode,
    ]);
}

function promo(array $atribut = []): PromoCode
{
    return PromoCode::create(array_replace([
        'code' => 'HEMAT20',
        'type' => PromoType::Percent,
        'value' => 20,
        'quota' => null,
        'used_count' => 0,
        'is_active' => true,
    ], $atribut));
}

// ----------------------------------------------------------- hitungannya

it('memotong persentase dari harga paket', function (): void {
    promo();

    $order = pesanDenganPromo('HEMAT20');

    expect($order->discount)->toBe((int) round($this->package->price * 0.2))
        ->and($order->total)->toBe($this->package->price - $order->discount);
});

it('memotong nominal tetap', function (): void {
    promo(['code' => 'POTONG50K', 'type' => PromoType::Fixed, 'value' => 50_000]);

    expect(pesanDenganPromo('POTONG50K')->discount)->toBe(50_000);
});

/*
 * Potongan tetap yang lebih besar dari harga tidak boleh menghasilkan
 * total negatif — pesanan yang justru berutang kepada pelanggan.
 */
it('tidak memotong melebihi harga paketnya', function (): void {
    promo(['code' => 'GRATIS', 'type' => PromoType::Fixed, 'value' => 999_000_000]);

    $order = pesanDenganPromo('GRATIS');

    expect($order->discount)->toBe($this->package->price)
        ->and($order->total)->toBe(0);
});

it('menerima kode tanpa peduli huruf besar-kecilnya', function (): void {
    promo();

    expect(pesanDenganPromo('hemat20')->promo_code_id)->not->toBeNull();
});

// ---------------------------------------------------------------- kuota

/*
 * used_count tidak pernah dinaikkan sebelum ini: hanya dibaca
 * isUsable(), tidak ada satu baris pun yang menambahnya. Kode berkuota
 * satu bisa dipakai siapa saja berkali-kali, dan kuotanya hiasan.
 */
it('menghitung setiap pemakaian promo', function (): void {
    $p = promo(['quota' => 5]);

    pesanDenganPromo('HEMAT20', 1);
    pesanDenganPromo('HEMAT20', 2);

    expect($p->fresh()->used_count)->toBe(2);
});

it('berhenti memberi potongan setelah kuotanya habis', function (): void {
    promo(['quota' => 1]);

    $pertama = pesanDenganPromo('HEMAT20', 1);
    $kedua = pesanDenganPromo('HEMAT20', 2);

    expect($pertama->discount)->toBeGreaterThan(0)
        ->and($kedua->discount)->toBe(0)
        ->and($kedua->promo_code_id)->toBeNull();
});

it('tidak membatasi kode yang kuotanya kosong', function (): void {
    $p = promo(['quota' => null]);

    pesanDenganPromo('HEMAT20', 1);
    pesanDenganPromo('HEMAT20', 2);
    pesanDenganPromo('HEMAT20', 3);

    expect($p->fresh()->used_count)->toBe(3);
});

// ------------------------------------------------------------- penolakan

it('mengabaikan kode yang dimatikan', function (): void {
    $p = promo(['is_active' => false]);

    expect(pesanDenganPromo('HEMAT20')->discount)->toBe(0)
        ->and($p->fresh()->used_count)->toBe(0);
});

it('mengabaikan kode yang sudah lewat masa berlakunya', function (): void {
    promo(['valid_until' => now()->subDay()]);

    expect(pesanDenganPromo('HEMAT20')->discount)->toBe(0);
});

it('mengabaikan kode yang tidak terdaftar', function (): void {
    expect(pesanDenganPromo('TIDAKADA')->discount)->toBe(0);
});

it('memesan seperti biasa tanpa kode promo', function (): void {
    $order = pesanDenganPromo(null);

    expect($order->discount)->toBe(0)
        ->and($order->total)->toBe($this->package->price)
        ->and($order->promo_code_id)->toBeNull();
});
