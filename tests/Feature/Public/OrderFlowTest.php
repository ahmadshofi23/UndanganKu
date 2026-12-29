<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Models\Client;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->package = Package::active()->orderBy('sort_order')->firstOrFail();
});

function pesanan(array $override = []): array
{
    return [
        'client_name' => 'Ahmad Shofi',
        'phone' => '081234567890',
        'event_type' => 'wedding',
        'party_a_nickname' => 'Erna',
        'party_b_nickname' => 'Dimas',
        'event_date' => now()->addMonths(6)->toDateString(),
        'package_slug' => test()->package->slug,
        'requested_slug' => 'erna-dimas',
        ...$override,
    ];
}

it('membuat pelanggan, pesanan, dan jejak auditnya', function () {
    $this->post(route('order.store'), pesanan())->assertRedirect();

    $order = Order::firstOrFail();

    expect($order->code)->toStartWith('UK-')
        ->and($order->status)->toBe(OrderStatus::Inquiry)
        ->and($order->source)->toBe('web')
        ->and($order->client->phone)->toBe('6281234567890')
        ->and($order->client->name)->toBe('Ahmad Shofi')
        ->and($order->events()->count())->toBe(1);
});

it('memberi klien Inertia perintah pindah halaman, bukan pengalihan XHR', function () {
    /*
     * Formulirnya dikirim lewat XHR oleh Inertia, dan XHR tidak bisa
     * mengikuti pengalihan lintas-origin. Dengan redirect()->away()
     * peramban hanya diam dan mencatat galat CORS: pesanannya masuk, tapi
     * pelanggan tidak pernah sampai ke WhatsApp — langkah paling
     * menentukan di seluruh produk ini buntu.
     *
     * Test lama hanya mem-POST tanpa header Inertia, jadi menerima 302 dan
     * lulus. Itu sebabnya bugnya tidak pernah tertangkap sampai alurnya
     * dijalankan di peramban sungguhan.
     */
    $response = $this->post(route('order.store'), pesanan(), ['X-Inertia' => 'true']);

    $response->assertStatus(409);

    $target = urldecode((string) $response->headers->get('X-Inertia-Location'));

    expect($target)->toStartWith('https://wa.me/')
        ->and($target)->toContain(Order::firstOrFail()->code);
});

it('mengarahkan pelanggan ke WhatsApp dengan data pesanannya', function () {
    // Belum ada pembayaran di web: pesan inilah serah-terima ke admin.
    $response = $this->post(route('order.store'), pesanan(['notes' => 'Mohon nuansa hijau']));

    $target = urldecode((string) $response->headers->get('Location'));
    $code = Order::firstOrFail()->code;

    expect($target)->toStartWith('https://wa.me/')
        ->and($target)->toContain($code)
        ->and($target)->toContain('Ahmad Shofi')
        ->and($target)->toContain('erna-dimas')
        ->and($target)->toContain('Mohon nuansa hijau');
});

it('mengunci alamat undangan selama masa cadang', function () {
    $this->post(route('order.store'), pesanan());

    $order = Order::firstOrFail();
    $hours = (int) config('undanganku.slug_reservation_hours');

    expect($order->requested_slug)->toBe('erna-dimas')
        ->and($order->slug_reserved_until->diffInHours(now()->addHours($hours)))->toBeLessThan(1);
});

it('menyalin harga paket ke pesanan, bukan menautkannya', function () {
    // Kenaikan harga nanti tidak boleh mengubah pesanan yang sudah masuk.
    $this->post(route('order.store'), pesanan());

    $order = Order::firstOrFail();

    expect($order->amount)->toBe($this->package->price)
        ->and($order->total)->toBe($this->package->price - $order->discount);
});

it('memakai kembali pelanggan lama berdasarkan nomornya', function () {
    // Nomor ditulis dua cara berbeda; tetap satu pelanggan.
    $this->post(route('order.store'), pesanan());
    $this->post(route('order.store'), pesanan([
        'phone' => '+62 812-3456-7890',
        'requested_slug' => 'erna-dimas-lagi',
    ]));

    expect(Client::count())->toBe(1)
        ->and(Order::count())->toBe(2);
});

it('tidak menimpa nama pelanggan yang sudah dirapikan admin', function () {
    $this->post(route('order.store'), pesanan());
    Client::firstOrFail()->forceFill(['name' => 'Ahmad Shofi Hasibuan'])->save();

    $this->post(route('order.store'), pesanan([
        'client_name' => 'ahmad',
        'requested_slug' => 'erna-dimas-dua',
    ]));

    expect(Client::firstOrFail()->name)->toBe('Ahmad Shofi Hasibuan');
});

it('menolak alamat yang sudah dipakai undangan lain', function () {
    Invitation::factory()->create(['slug' => 'erna-dimas']);

    $this->post(route('order.store'), pesanan())
        ->assertSessionHasErrors('requested_slug');

    expect(Order::count())->toBe(0);
});

it('menolak tanggal acara yang sudah lewat', function () {
    $this->post(route('order.store'), pesanan(['event_date' => now()->subDay()->toDateString()]))
        ->assertSessionHasErrors('event_date');
});

it('menolak nomor WhatsApp yang tidak dikenali', function () {
    $this->post(route('order.store'), pesanan(['phone' => '12']))
        ->assertSessionHasErrors('phone');
});

it('menolak kiriman yang mengisi honeypot', function () {
    $this->post(route('order.store'), pesanan(['website' => 'http://spam.example']))
        ->assertSessionHasErrors('website');

    expect(Order::count())->toBe(0);
});

it('menolak tema yang tier-nya di atas paket', function () {
    $basic = Package::where('theme_tier', 'basic')->firstOrFail();
    $mahal = Theme::selectable()->get()->first(fn (Theme $t) => ! $basic->allowsTheme($t));

    expect($mahal)->not->toBeNull();

    $this->post(route('order.store'), pesanan([
        'package_slug' => $basic->slug,
        'theme_slug' => $mahal->slug,
    ]))->assertSessionHasErrors('theme_slug');
});

it('membatasi berapa sering satu IP boleh memesan', function () {
    // 5 per jam (dokumen 04 §1).
    for ($i = 0; $i < 5; $i++) {
        $this->post(route('order.store'), pesanan(['requested_slug' => "erna-dimas-{$i}"]));
    }

    $this->post(route('order.store'), pesanan(['requested_slug' => 'erna-dimas-x']))
        ->assertStatus(429);
});
