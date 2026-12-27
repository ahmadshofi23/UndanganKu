<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Mail\CustomerOrderMail;
use App\Models\Client;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\OrderEmail;
use App\Models\User;
use App\Services\Notification\CustomerEmail;
use App\Services\Notification\CustomerMessages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function pesananSiapEmail(
    OrderStatus $status = OrderStatus::WaitingData,
    ?string $email = 'customer@contoh.test',
): Order {
    $invitation = Invitation::factory()->create();

    return Order::factory()->create([
        'invitation_id' => $invitation->id,
        'status' => $status,
        'client_id' => Client::factory()->create(['email' => $email])->id,
    ]);
}

// ------------------------------------------------------------- pengiriman

it('mengirim tautan portal ke alamat customer', function (): void {
    Mail::fake();

    $order = pesananSiapEmail();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.orders.email', $order), ['key' => 'paid'])
        ->assertRedirect();

    Mail::assertQueued(
        CustomerOrderMail::class,
        fn (CustomerOrderMail $mail): bool => $mail->hasTo('customer@contoh.test')
            && $mail->key === 'paid',
    );
});

it('mengirim tombol ke tautan yang sama dengan pesan WhatsApp', function (): void {
    Mail::fake();

    $order = pesananSiapEmail();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.orders.email', $order), ['key' => 'paid']);

    Mail::assertQueued(
        CustomerOrderMail::class,
        // Tautan di tombol email tidak boleh menyimpang dari yang
        // dikirim lewat WhatsApp.
        fn (CustomerOrderMail $mail): bool => str_contains($mail->actionUrl, '/isi/'),
    );
});

it('mencatat email yang terkirim beserta alamatnya', function (): void {
    Mail::fake();

    $order = pesananSiapEmail();
    $admin = User::factory()->create();

    $this->actingAs($admin)->post(route('admin.orders.email', $order), ['key' => 'paid']);

    $catatan = OrderEmail::where('order_id', $order->id)->sole();

    expect($catatan->key)->toBe('paid')
        ->and($catatan->email)->toBe('customer@contoh.test')
        ->and($catatan->sent_by)->toBe($admin->id);
});

it('menolak mengirim ketika customer belum punya email', function (): void {
    Mail::fake();

    $order = pesananSiapEmail(email: null);

    $this->actingAs(User::factory()->create())
        ->post(route('admin.orders.email', $order), ['key' => 'paid'])
        ->assertRedirect()
        ->assertSessionHas('error');

    Mail::assertNothingQueued();

    expect(OrderEmail::count())->toBe(0);
});

it('menolak kunci pesan yang tidak dikenal', function (): void {
    Mail::fake();

    $order = pesananSiapEmail();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.orders.email', $order), ['key' => 'apa_saja'])
        ->assertSessionHasErrors('key');

    Mail::assertNothingQueued();
});

it('menolak pesan yang tidak punya tautan pada status itu', function (): void {
    Mail::fake();

    // Pesanan tanpa undangan tidak punya tautan portal sama sekali.
    $order = Order::factory()->create([
        'invitation_id' => null,
        'status' => OrderStatus::WaitingData,
        'client_id' => Client::factory()->create(['email' => 'a@contoh.test'])->id,
    ]);

    $this->actingAs(User::factory()->create())
        ->post(route('admin.orders.email', $order), ['key' => 'paid'])
        ->assertSessionHas('error');

    Mail::assertNothingQueued();
});

// ------------------------------------------------------------------- isi

it('menyusun subjek dan tombol dari berkas bahasa', function (): void {
    $order = pesananSiapEmail();

    $mail = new CustomerOrderMail(
        $order,
        'paid',
        ['code' => $order->code, 'client_name' => 'Ayu', 'expires_at' => '1 Januari 2027'],
        'https://contoh.test/isi/abc',
    );

    expect($mail->envelope()->subject)->toContain($order->code);

    $html = $mail->render();

    expect($html)->toContain('https://contoh.test/isi/abc')
        ->toContain('Isi Data Undangan')
        ->toContain('1 Januari 2027');
});

it('tidak pernah mengirim URL admin ke customer', function (): void {
    /*
     * Pesan "published" dulu memuat route('admin.guests.message'), yaitu
     * halaman di dalam grup admin: customer yang menekannya mendarat di
     * halaman login.
     */
    $order = pesananSiapEmail(OrderStatus::Published);
    $teks = app(CustomerMessages::class)
        ->build($order, 'published');

    expect($teks['text'])->not->toContain('/admin/');
});

// -------------------------------------------------------------- riwayat

it('menyertakan riwayat kirim di halaman pesanan', function (): void {
    Mail::fake();

    $order = pesananSiapEmail();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.orders.email', $order), ['key' => 'paid']);

    $this->actingAs(User::factory()->create())
        ->get(route('admin.orders.show', $order))
        ->assertInertia(function ($page) {
            $page->where('order.customer_email', 'customer@contoh.test')
                ->where('order.messages.0.email_sendable', true)
                ->where(
                    'order.messages.0.email_sent.email',
                    'customer@contoh.test',
                );
        });
});

it('menandai pesan tidak bisa diemail tanpa alamat', function (): void {
    $order = pesananSiapEmail(email: null);

    $this->actingAs(User::factory()->create())
        ->get(route('admin.orders.show', $order))
        ->assertInertia(fn ($page) => $page
            ->where('order.customer_email', null)
            ->where('order.messages.0.email_sendable', false));
});

it('hanya menyimpan catatan terakhir per kunci', function (): void {
    Mail::fake();

    $order = pesananSiapEmail();
    $admin = User::factory()->create();

    $this->actingAs($admin)->post(route('admin.orders.email', $order), ['key' => 'paid']);
    $this->travel(2)->hours();
    $this->actingAs($admin)->post(route('admin.orders.email', $order), ['key' => 'paid']);

    // Dua kiriman tercatat dua baris, tapi panel hanya menampilkan yang terakhir.
    expect(OrderEmail::where('order_id', $order->id)->count())->toBe(2)
        ->and(app(CustomerEmail::class)->history($order))->toHaveCount(1);
});
