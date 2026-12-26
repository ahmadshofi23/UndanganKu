<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Mail\AdminOrderNotification;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\OrderReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

/** Pesanan yang sudah menunggu data selama $days hari. */
function menunggu(int $days, OrderStatus $status = OrderStatus::WaitingData): Order
{
    $invitation = Invitation::factory()->create();
    $order = Order::factory()->create(['invitation_id' => $invitation->id, 'status' => $status]);

    // created_at tidak mass-assignable, jadi digeser setelah dibuat.
    $order->events()->create([
        'from_status' => OrderStatus::Paid,
        'to_status' => OrderStatus::WaitingData,
        'actor_type' => 'admin',
    ])->forceFill(['created_at' => now()->subDays($days)])->save();

    return $order->refresh();
}

beforeEach(function () {
    config()->set('undanganku.admin_email', 'admin@undanganku.test');
    Mail::fake();
});

it('belum mengingatkan sebelum tiga hari', function (int $days) {
    menunggu($days);

    $this->artisan('undanganku:kirim-pengingat')->assertSuccessful();

    Mail::assertNothingQueued();
})->with([0, 1, 2]);

it('mengingatkan pada tonggak yang sudah terlewati', function (int $days, string $kind) {
    $order = menunggu($days);

    $this->artisan('undanganku:kirim-pengingat')->assertSuccessful();

    Mail::assertQueued(AdminOrderNotification::class,
        fn (AdminOrderNotification $mail) => $mail->key === 'intake_stalled');

    expect($order->reminders()->pluck('kind')->all())->toBe([$kind]);
})->with([
    [3, 'intake_h3'],
    [7, 'intake_h7'],
    [14, 'intake_h14'],
    // Perintah yang tidak berjalan sehari tidak boleh membuat tonggak
    // terlewat selamanya: yang dipakai adalah tonggak terbesar yang lewat.
    [5, 'intake_h3'],
    [30, 'intake_h14'],
]);

it('tidak mengirim pengingat yang sama dua kali', function () {
    $order = menunggu(7);

    $this->artisan('undanganku:kirim-pengingat')->assertSuccessful();
    $this->artisan('undanganku:kirim-pengingat')->assertSuccessful();

    // Tanpa catatan, perintah harian akan mengirim pesan yang sama tiap hari
    // sampai customer memblokir nomornya.
    Mail::assertQueuedCount(1);
    expect($order->reminders()->count())->toBe(1);
});

it('berhenti setelah H+14 dan menyerahkan ke admin', function () {
    $order = menunggu(14);

    $this->artisan('undanganku:kirim-pengingat');
    OrderReminder::query()->update(['sent_at' => now()->subDays(10)]);
    $order->refresh();

    // Hari ke-40 pun tidak ada pengingat kelima.
    $order->events()->update(['created_at' => now()->subDays(40)]);
    $this->artisan('undanganku:kirim-pengingat')->assertSuccessful();

    Mail::assertQueuedCount(1);

    $mail = Mail::queued(AdminOrderNotification::class)->first();
    expect($mail->body)->toContain('hubungi customer langsung');
});

it('melewati pesanan yang sudah lewat tahap menunggu data', function () {
    menunggu(20, OrderStatus::InProgress);

    $this->artisan('undanganku:kirim-pengingat')->assertSuccessful();

    Mail::assertNothingQueued();
});

it('tidak mengirim apa pun pada dry-run', function () {
    $order = menunggu(7);

    $this->artisan('undanganku:kirim-pengingat', ['--dry-run' => true])
        ->expectsOutputToContain($order->code)
        ->assertSuccessful();

    Mail::assertNothingQueued();
    expect($order->reminders()->count())->toBe(0);
});

it('menyertakan teks pengingat siap kirim untuk admin', function () {
    $order = menunggu(3);

    $this->artisan('undanganku:kirim-pengingat');

    $mail = Mail::queued(AdminOrderNotification::class)->first();

    expect($mail->body)
        ->toContain('Teks pengingat yang bisa dikirim')
        ->toContain('/isi/');
});

it('mengingatkan acara yang tinggal seminggu', function () {
    $invitation = Invitation::factory()->create();
    $order = Order::factory()->create([
        'invitation_id' => $invitation->id,
        'status' => OrderStatus::Published,
        'event_date' => now()->addDays(5),
    ]);

    $this->artisan('undanganku:kirim-pengingat')->assertSuccessful();
    $this->artisan('undanganku:kirim-pengingat')->assertSuccessful();

    // Sekali saja: pengingat kedua soal acara yang sama hanya kebisingan di
    // minggu tersibuk customer.
    Mail::assertQueuedCount(1);
    expect($order->reminders()->pluck('kind')->all())->toBe(['event_soon']);
});

it('tidak mengingatkan acara yang masih jauh', function () {
    Order::factory()->create([
        'invitation_id' => Invitation::factory()->create()->id,
        'status' => OrderStatus::Published,
        'event_date' => now()->addDays(30),
    ]);

    $this->artisan('undanganku:kirim-pengingat')->assertSuccessful();

    Mail::assertNothingQueued();
});

it('mengingatkan masa aktif yang hampir habis', function () {
    $invitation = Invitation::factory()->create(['expires_at' => now()->addDays(4)]);
    $order = Order::factory()->create([
        'invitation_id' => $invitation->id,
        'status' => OrderStatus::Published,
        'event_date' => now()->subMonths(2),
    ]);

    $this->artisan('undanganku:kirim-pengingat')->assertSuccessful();

    expect($order->reminders()->pluck('kind')->all())->toBe(['expiring_soon']);

    $mail = Mail::queued(AdminOrderNotification::class)->first();
    expect($mail->body)->toContain('Tawarkan perpanjangan');
});

it('tidak mengingatkan undangan tanpa masa berlaku', function () {
    Order::factory()->create([
        'invitation_id' => Invitation::factory()->create(['expires_at' => null])->id,
        'status' => OrderStatus::Published,
        'event_date' => now()->subMonths(2),
    ]);

    $this->artisan('undanganku:kirim-pengingat')->assertSuccessful();

    Mail::assertNothingQueued();
});
