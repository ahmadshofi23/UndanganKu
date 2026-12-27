<?php

declare(strict_types=1);

use App\Enums\Attendance;
use App\Enums\InvitationStatus;
use App\Enums\OrderStatus;
use App\Mail\AdminOrderNotification;
use App\Mail\CustomerEventRecap;
use App\Models\Client;
use App\Models\Guest;
use App\Models\GuestCheckin;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\OrderReminder;
use App\Models\Rsvp;
use App\Services\Notification\EventRecap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function pesananSelesaiAcara(
    int $hariLalu = 1,
    ?string $email = 'customer@contoh.test',
): Order {
    $invitation = Invitation::factory()->create(['status' => InvitationStatus::Published]);

    return Order::factory()->create([
        'invitation_id' => $invitation->id,
        'status' => OrderStatus::Published,
        'event_date' => now()->subDays($hariLalu)->toDateString(),
        'client_id' => Client::factory()->create(['email' => $email])->id,
    ]);
}

function balas(Invitation $invitation, Attendance $attendance, int $headcount = 1, ?string $message = null): Rsvp
{
    return Rsvp::create([
        'invitation_id' => $invitation->id,
        'name' => 'Tamu '.fake()->unique()->numberBetween(1, 9999),
        'attendance' => $attendance,
        'headcount' => $headcount,
        'message' => $message,
        'is_approved' => true,
    ]);
}

function jalankanPengingat(): void
{
    test()->artisan('undanganku:kirim-pengingat')->assertSuccessful();
}

// ----------------------------------------------------------------- angka

it('menghitung RSVP per jawaban dan jumlah orangnya', function (): void {
    $order = pesananSelesaiAcara();
    $invitation = $order->invitation;

    balas($invitation, Attendance::Hadir, 3);
    balas($invitation, Attendance::Hadir, 2);
    balas($invitation, Attendance::Tidak);
    balas($invitation, Attendance::Ragu);

    $angka = app(EventRecap::class)->for($invitation);

    expect($angka['attending'])->toBe(2)
        ->and($angka['declined'])->toBe(1)
        ->and($angka['unsure'])->toBe(1)
        // Jumlah orang, bukan jumlah balasan: itu angka untuk katering.
        ->and($angka['headcount'])->toBe(5);
});

it('menghitung tamu diundang dan yang membuka undangan', function (): void {
    $order = pesananSelesaiAcara();
    $invitation = $order->invitation;

    Guest::factory()->count(3)->for($invitation)->create(['opened_at' => null]);
    Guest::factory()->count(2)->for($invitation)->create(['opened_at' => now()]);

    $angka = app(EventRecap::class)->for($invitation);

    expect($angka['invited'])->toBe(5)->and($angka['opened'])->toBe(2);
});

it('hanya menghitung ucapan yang sudah dimoderasi', function (): void {
    $order = pesananSelesaiAcara();
    $invitation = $order->invitation;

    balas($invitation, Attendance::Hadir, 1, 'Selamat ya!');
    // Email tidak bisa ditarik kembali, jadi yang belum disetujui tidak ikut.
    Rsvp::create([
        'invitation_id' => $invitation->id,
        'name' => 'Anonim',
        'attendance' => Attendance::Hadir,
        'headcount' => 1,
        'message' => 'Belum dimoderasi',
        'is_approved' => false,
    ]);

    $angka = app(EventRecap::class)->for($invitation);

    expect($angka['wishes'])->toBe(1)
        ->and($angka['latest_wishes'])->toHaveCount(1)
        ->and($angka['latest_wishes'][0]['message'])->toBe('Selamat ya!');
});

it('membawa paling banyak lima ucapan di dalam email', function (): void {
    $order = pesananSelesaiAcara();
    $invitation = $order->invitation;

    for ($i = 1; $i <= 8; $i++) {
        balas($invitation, Attendance::Hadir, 1, "Ucapan {$i}");
    }

    $angka = app(EventRecap::class)->for($invitation);

    expect($angka['wishes'])->toBe(8)->and($angka['latest_wishes'])->toHaveCount(5);
});

it('melaporkan check-in hanya ketika datanya ada', function (): void {
    $order = pesananSelesaiAcara();
    $invitation = $order->invitation;
    $guest = Guest::factory()->for($invitation)->create();

    expect(app(EventRecap::class)->for($invitation)['checked_in'])->toBe(0);

    GuestCheckin::create([
        'guest_id' => $guest->id,
        'checked_in_at' => now(),
        'headcount' => 2,
    ]);

    $angka = app(EventRecap::class)->for($invitation);

    expect($angka['checked_in'])->toBe(1)
        ->and($angka['checked_in_headcount'])->toBe(2);
});

// -------------------------------------------------------------- kiriman

it('mengirim rekap ke customer sehari setelah acara', function (): void {
    Mail::fake();

    $order = pesananSelesaiAcara();
    balas($order->invitation, Attendance::Hadir, 2);

    jalankanPengingat();

    Mail::assertQueued(
        CustomerEventRecap::class,
        fn (CustomerEventRecap $mail): bool => $mail->hasTo('customer@contoh.test')
            && $mail->recap['headcount'] === 2,
    );
});

it('tidak mengirim rekap sebelum acaranya lewat', function (): void {
    Mail::fake();

    Order::factory()->create([
        'invitation_id' => Invitation::factory()->create()->id,
        'status' => OrderStatus::Published,
        'event_date' => now()->addDay()->toDateString(),
        'client_id' => Client::factory()->create(['email' => 'a@contoh.test'])->id,
    ]);

    jalankanPengingat();

    Mail::assertNotQueued(CustomerEventRecap::class);
});

it('mengirim rekap hanya sekali', function (): void {
    Mail::fake();

    $order = pesananSelesaiAcara();

    jalankanPengingat();
    jalankanPengingat();

    Mail::assertQueued(CustomerEventRecap::class, 1);

    expect(OrderReminder::where('order_id', $order->id)->where('kind', 'post_event')->count())
        ->toBe(1);
});

it('masih mengirim rekap yang tertunda beberapa hari', function (): void {
    Mail::fake();

    // Perintah yang tidak berjalan sehari tidak boleh membuat rekap
    // hilang selamanya.
    pesananSelesaiAcara(hariLalu: 4);

    jalankanPengingat();

    Mail::assertQueued(CustomerEventRecap::class);
});

it('berhenti mengirim rekap acara yang sudah terlalu lama lewat', function (): void {
    Mail::fake();

    // Rekap acara bulan lalu yang baru sampai hari ini bukan kabar baik.
    pesananSelesaiAcara(hariLalu: 30);

    jalankanPengingat();

    Mail::assertNotQueued(CustomerEventRecap::class);
});

it('memberi tahu admin ketika customer tidak punya email', function (): void {
    Mail::fake();
    config(['undanganku.admin_email' => 'admin@contoh.test']);

    $order = pesananSelesaiAcara(email: null);

    jalankanPengingat();

    Mail::assertNotQueued(CustomerEventRecap::class);

    // Tanpa ini admin tidak pernah tahu ada rekap yang tidak sampai.
    Mail::assertQueued(
        AdminOrderNotification::class,
        fn (AdminOrderNotification $mail): bool => $mail->key === 'event_recap_sent'
            && str_contains((string) $mail->body, 'belum punya alamat email'),
    );

    expect(OrderReminder::where('order_id', $order->id)->where('kind', 'post_event')->count())
        ->toBe(1);
});

it('tidak mengirim apa pun pada dry-run', function (): void {
    Mail::fake();

    $order = pesananSelesaiAcara();

    $this->artisan('undanganku:kirim-pengingat --dry-run')->assertSuccessful();

    Mail::assertNothingQueued();

    expect(OrderReminder::where('order_id', $order->id)->count())->toBe(0);
});

// ------------------------------------------------------------------ isi

it('menyusun email rekap tanpa menyebut RSVP sebagai kehadiran', function (): void {
    $order = pesananSelesaiAcara();
    $invitation = $order->invitation;

    balas($invitation, Attendance::Hadir, 2, 'Bahagia selalu!');

    $mail = new CustomerEventRecap(
        $order,
        app(EventRecap::class)->for($invitation),
        ['client_name' => 'Ayu', 'couple' => 'Ayu & Rizky', 'code' => $order->code],
        'https://contoh.test/ayu-rizky',
    );

    $html = $mail->render();

    expect($mail->envelope()->subject)->toContain('Ayu & Rizky')
        ->and($html)->toContain('Bahagia selalu!')
        ->toContain('https://contoh.test/ayu-rizky')
        // Tanpa scanner, angka RSVP tidak boleh dibaca sebagai kehadiran.
        ->toContain('balasan RSVP tamu')
        ->not->toContain('Tercatat hadir di lokasi');
});

it('menampilkan baris check-in begitu ada datanya', function (): void {
    $order = pesananSelesaiAcara();
    $invitation = $order->invitation;
    $guest = Guest::factory()->for($invitation)->create();

    GuestCheckin::create([
        'guest_id' => $guest->id,
        'checked_in_at' => now(),
        'headcount' => 3,
    ]);

    $mail = new CustomerEventRecap(
        $order,
        app(EventRecap::class)->for($invitation),
        ['client_name' => 'Ayu', 'couple' => 'Ayu & Rizky', 'code' => $order->code],
        'https://contoh.test/ayu-rizky',
    );

    $html = $mail->render();

    expect($html)->toContain('Tercatat hadir di lokasi')
        ->not->toContain('balasan RSVP tamu');
});
