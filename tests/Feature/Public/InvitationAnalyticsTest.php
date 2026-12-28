<?php

declare(strict_types=1);

use App\Enums\Attendance;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationVisit;
use App\Models\Order;
use App\Models\Rsvp;
use App\Services\Invitation\InvitationAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->invitation = Invitation::where('slug', 'sage-arch')->firstOrFail();
    $this->order = Order::factory()->create();
    $this->order->client->forceFill(['phone' => '6281234567890'])->save();
    $this->invitation->forceFill([
        'order_id' => $this->order->id,
        'published_at' => now()->subWeek(),
    ])->save();
    // Undangan demo sudah berisi tamu, RSVP dan kunjungan dari seeder;
    // dikosongkan supaya setiap test menghitung datanya sendiri.
    $this->invitation->guests()->delete();
    Rsvp::where('invitation_id', $this->invitation->id)->delete();
    InvitationVisit::where('invitation_id', $this->invitation->id)->delete();
});

/** Buka halaman cek pesanan sebagai customer. */
function cek(Order $order)
{
    return test()->post(route('order.track.lookup'), [
        'code' => $order->code,
        'phone' => '081234567890',
    ]);
}

/** Tamu dengan keadaan tertentu. */
function tamuUji(Invitation $inv, bool $dibuka = false): Guest
{
    return Guest::factory()->for($inv)->create([
        'opened_at' => $dibuka ? now()->subDay() : null,
    ]);
}

// ------------------------------------------------------------- yang dihitung

it('menghitung tamu yang sudah dan belum membuka', function () {
    tamuUji($this->invitation, dibuka: true);
    tamuUji($this->invitation, dibuka: true);
    tamuUji($this->invitation);

    $ringkas = app(InvitationAnalytics::class)->summary($this->invitation);

    expect($ringkas['invited'])->toBe(3)
        ->and($ringkas['opened'])->toBe(2)
        ->and($ringkas['not_opened'])->toBe(1);
});

it('memakai penghitung undangan untuk total kunjungan', function () {
    // Baris kunjungan dipangkas setelah 90 hari; penghitungnya tidak,
    // jadi angka seumur hidup harus diambil dari sana.
    $this->invitation->forceFill(['view_count' => 87])->save();

    expect(app(InvitationAnalytics::class)->summary($this->invitation)['views'])->toBe(87);
});

it('memecah balasan RSVP', function () {
    $hadir = tamuUji($this->invitation);
    Rsvp::factory()->for($this->invitation)->for($hadir)
        ->create(['attendance' => Attendance::Hadir, 'headcount' => 3]);
    Rsvp::factory()->for($this->invitation)->for(tamuUji($this->invitation))
        ->create(['attendance' => Attendance::Tidak, 'headcount' => 1]);
    Rsvp::factory()->for($this->invitation)->for(tamuUji($this->invitation))
        ->create(['attendance' => Attendance::Ragu, 'headcount' => 2]);
    tamuUji($this->invitation);

    $r = app(InvitationAnalytics::class)->summary($this->invitation);

    expect($r['rsvp_total'])->toBe(3)
        ->and($r['attending'])->toBe(1)
        ->and($r['declined'])->toBe(1)
        ->and($r['unsure'])->toBe(1)
        ->and($r['no_reply'])->toBe(1)
        // Jumlah orang, bukan jumlah balasan, dan hanya yang hadir.
        ->and($r['headcount'])->toBe(3);
});

it('tidak pernah menghasilkan belum-menjawab yang minus', function () {
    /*
     * Balasan bisa datang dari nama yang diketik sendiri dan tidak ada
     * di daftar tamu. Menghitungnya sebagai pengurangan jumlah akan
     * menghasilkan angka minus.
     */
    $tamu = tamuUji($this->invitation);
    Rsvp::factory()->for($this->invitation)->for($tamu)->create();
    Rsvp::factory()->for($this->invitation)->create(['guest_id' => null]);
    Rsvp::factory()->for($this->invitation)->create(['guest_id' => null]);

    $r = app(InvitationAnalytics::class)->summary($this->invitation);

    expect($r['rsvp_total'])->toBe(3)
        ->and($r['invited'])->toBe(1)
        ->and($r['no_reply'])->toBe(0);
});

it('hanya menghitung ucapan yang sudah disetujui', function () {
    Rsvp::factory()->for($this->invitation)->create([
        'message' => 'Selamat ya', 'is_approved' => true,
    ]);
    Rsvp::factory()->for($this->invitation)->create([
        'message' => 'Belum dimoderasi', 'is_approved' => false,
    ]);
    Rsvp::factory()->for($this->invitation)->create([
        'message' => null, 'is_approved' => true,
    ]);

    expect(app(InvitationAnalytics::class)->summary($this->invitation)['wishes'])->toBe(1);
});

// -------------------------------------------------------------- grafik harian

it('selalu mengembalikan empat belas hari', function () {
    $harian = app(InvitationAnalytics::class)->daily($this->invitation);

    expect($harian)->toHaveCount(14);
});

it('menyertakan hari tanpa kunjungan sebagai nol', function () {
    // Melewati hari sepi akan memampatkan grafiknya dan memberi kesan
    // ramai merata.
    InvitationVisit::factory()->for($this->invitation)->create(['created_at' => now()]);

    $harian = app(InvitationAnalytics::class)->daily($this->invitation);

    expect(collect($harian)->sum('visits'))->toBe(1)
        ->and(collect($harian)->where('visits', 0))->toHaveCount(13);
});

it('berakhir di hari ini', function () {
    $harian = app(InvitationAnalytics::class)->daily($this->invitation);

    expect(end($harian)['date'])->toBe(now(config('undanganku.display_timezone'))->toDateString());
});

it('mengelompokkan kunjungan menurut tanggal setempat, bukan UTC', function () {
    /*
     * Pukul 18.00 UTC adalah pukul 01.00 WIB keesokan harinya. Undangan
     * paling sering dibuka malam hari, jadi pengelompokan menurut jam
     * server akan menaruh sebagian kunjungan di tanggal sebelumnya.
     *
     * Waktunya dibangun dalam UTC, bukan WIB: Carbon berzona lain
     * disimpan jam dindingnya apa adanya oleh driver, jadi 01.00 WIB
     * akan masuk sebagai 01.00 UTC dan test-nya tidak menguji apa pun.
     */
    $utc = now()->subDay()->startOfDay()->setTime(18, 0);
    $zona = config('undanganku.display_timezone');

    InvitationVisit::factory()->for($this->invitation)->create(['created_at' => $utc]);

    $harian = collect(app(InvitationAnalytics::class)->daily($this->invitation));

    expect($utc->copy()->setTimezone($zona)->toDateString())
        ->not->toBe($utc->toDateString())
        ->and($harian->firstWhere('date', $utc->copy()->setTimezone($zona)->toDateString())['visits'])->toBe(1)
        ->and($harian->firstWhere('date', $utc->toDateString())['visits'])->toBe(0);
});

it('tidak menghitung kunjungan undangan lain', function () {
    $lain = Invitation::where('slug', '!=', 'sage-arch')->firstOrFail();
    InvitationVisit::factory()->for($lain)->create(['created_at' => now()]);

    expect(collect(app(InvitationAnalytics::class)->daily($this->invitation))->sum('visits'))->toBe(0);
});

// ------------------------------------------------------------ di halamannya

it('menampilkan analitik di halaman cek pesanan', function () {
    tamuUji($this->invitation, dibuka: true);

    cek($this->order)->assertInertia(fn (Assert $page) => $page
        ->has('order.analytics.summary')
        ->has('order.analytics.daily', 14)
        ->where('order.analytics.summary.opened', 1));
});

it('tidak menampilkan apa-apa sebelum undangan terbit', function () {
    // Deretan nol membuat customer mengira ada yang rusak, padahal
    // undangannya memang belum dibagikan.
    $this->invitation->forceFill(['published_at' => null])->save();

    cek($this->order)->assertInertia(fn (Assert $page) => $page->where('order.analytics', null));
});

it('tidak menampilkan apa-apa untuk pesanan tanpa undangan', function () {
    $kosong = Order::factory()->create();
    $kosong->client->forceFill(['phone' => '6289999888777'])->save();

    test()->post(route('order.track.lookup'), [
        'code' => $kosong->code,
        'phone' => '089999888777',
    ])->assertInertia(fn (Assert $page) => $page->where('order.analytics', null));
});

it('tidak membocorkan nama tamu mana pun', function () {
    /*
     * Halaman ini dijaga kode pesanan dan nomor telepon, bukan tautan
     * rahasia. Angkanya boleh, daftar tamunya tidak.
     */
    Guest::factory()->for($this->invitation)->create([
        'name' => 'Bapak Rahasia Sekali',
        'opened_at' => now(),
    ]);

    cek($this->order)->assertDontSee('Bapak Rahasia Sekali');
});

// ---------------------------------------------------- masa aktif (§4.7)

it('menunjukkan masa aktif ke customer sebelum habis', function () {
    /*
     * Halaman 410 sudah mengajak menghubungi WhatsApp, tapi saat itu
     * tamu sudah telanjur menemuinya — dan itu yang paling mahal.
     */
    $this->invitation->forceFill(['expires_at' => now()->addDays(12)])->save();

    cek($this->order)->assertInertia(fn (Assert $page) => $page
        ->where('order.expired', false)
        ->where('order.expires_in_days', 12)
        ->has('order.expires_at'));
});

it('menandai undangan yang masa aktifnya sudah lewat', function () {
    $this->invitation->forceFill(['expires_at' => now()->subDays(3)])->save();

    cek($this->order)->assertInertia(fn (Assert $page) => $page
        ->where('order.expired', true)
        ->where('order.expires_in_days', -3));
});
