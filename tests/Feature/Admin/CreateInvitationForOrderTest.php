<?php

declare(strict_types=1);

use App\Enums\InvitationStatus;
use App\Enums\OrderStatus;
use App\Enums\PersonRole;
use App\Enums\ThemeStatus;
use App\Enums\VersionStatus;
use App\Models\EventType;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->admin = User::factory()->admin()->create();
    $this->wedding = EventType::where('key', 'wedding')->firstOrFail();
    $this->sage = Theme::where('slug', 'sage-arch')->firstOrFail();
});

/** Pesanan yang siap dibuatkan undangan, tanpa undangan. */
function pesananSiap(array $atribut = []): Order
{
    return Order::factory()->create(array_merge([
        'package_id' => Package::where('slug', 'basic')->value('id'),
        'theme_id' => test()->sage->id,
        'event_type_id' => test()->wedding->id,
        'party_a_nickname' => 'Dewi',
        'party_b_nickname' => 'Fajar',
        'requested_slug' => 'dewi-fajar',
        'status' => OrderStatus::WaitingData,
        'invitation_id' => null,
    ], $atribut));
}

function buat(Order $order, array $ubah = []): TestResponse
{
    return test()->actingAs(test()->admin)->post(
        route('admin.orders.invitation.store', $order),
        array_merge([
            'event_type_id' => test()->wedding->id,
            'theme_id' => test()->sage->id,
            'slug' => 'dewi-fajar',
            'party_a_nickname' => 'Dewi',
            'party_b_nickname' => 'Fajar',
        ], $ubah),
    );
}

// ----------------------------------------------------------- jalan utama

it('membuat undangan draf dan menautkannya ke pesanan', function () {
    $order = pesananSiap();

    buat($order)->assertRedirect();

    $invitation = $order->fresh()->invitation;

    expect($invitation)->not->toBeNull()
        ->and($invitation->slug)->toBe('dewi-fajar')
        ->and($invitation->status)->toBe(InvitationStatus::Draft)
        ->and($invitation->is_demo)->toBeFalse()
        ->and($invitation->order_id)->toBe($order->id)
        ->and($invitation->client_id)->toBe($order->client_id);
});

it('memaku undangan ke versi tema yang sedang terbit', function () {
    /*
     * Versi dipaku sejak awal supaya penerbitan tema berikutnya tidak
     * diam-diam mengubah undangan yang sudah dibagikan ke tamu.
     */
    $order = pesananSiap();

    buat($order);

    $terbit = $this->sage->versions()->where('status', ThemeStatus::Published)->firstOrFail();

    expect($order->fresh()->invitation->theme_version_id)->toBe($terbit->id);
});

it('membiarkan masa aktif kosong sampai diterbitkan', function () {
    // Masa aktif milik pelanggan mulai berjalan saat tamu bisa membuka,
    // bukan saat admin mulai menyusun.
    $order = pesananSiap();

    buat($order);

    expect($order->fresh()->invitation->expires_at)->toBeNull();
});

it('menyusun judul dari jenis acara dan nama panggilan', function () {
    $order = pesananSiap();

    buat($order);

    expect($order->fresh()->invitation->title)->toBe('Pernikahan Dewi & Fajar');
});

it('memakai judul yang diketik admin bila ada', function () {
    $order = pesananSiap();

    buat($order, ['title' => 'Walimatul Ursy Dewi & Fajar']);

    expect($order->fresh()->invitation->title)->toBe('Walimatul Ursy Dewi & Fajar');
});

it('membuat dua baris mempelai dari nama panggilan', function () {
    $order = pesananSiap();

    buat($order);

    $persons = $order->fresh()->invitation->persons()->orderBy('sort_order')->get();

    expect($persons)->toHaveCount(2)
        ->and($persons[0]->role)->toBe(PersonRole::Bride)
        ->and($persons[0]->nickname)->toBe('Dewi')
        ->and($persons[1]->role)->toBe(PersonRole::Groom)
        ->and($persons[1]->nickname)->toBe('Fajar');
});

it('memakai satu tokoh utama untuk acara yang tidak berpasangan', function () {
    $khitanan = EventType::where('key', 'khitanan')->firstOrFail();
    $order = pesananSiap(['event_type_id' => $khitanan->id, 'party_b_nickname' => null]);

    buat($order, ['event_type_id' => $khitanan->id, 'party_b_nickname' => null]);

    $persons = $order->fresh()->invitation->persons;

    expect($persons)->toHaveCount(1)
        ->and($persons[0]->role)->toBe(PersonRole::Child);
});

it('mencatat pembuatan di linimasa pesanan', function () {
    $order = pesananSiap();
    $sebelum = $order->events()->count();

    buat($order);

    $event = $order->fresh()->events()->latest('id')->first();

    expect($order->fresh()->events()->count())->toBe($sebelum + 1)
        ->and($event->note)->toContain('dewi-fajar')
        ->and($event->actor_id)->toBe($this->admin->id);
});

// ------------------------------------------------------------- penolakan

it('menolak alamat yang sudah dipakai, termasuk beda huruf besar-kecil', function () {
    // Indeks uniknya di lower(slug); tanpa perbandingan yang sama,
    // validasi lolos lalu PostgreSQL yang menolak.
    $order = pesananSiap();

    buat($order, ['slug' => 'SAGE-ARCH'])->assertSessionHasErrors('slug');

    expect($order->fresh()->invitation)->toBeNull();
});

it('menolak alamat milik undangan yang sudah dihapus', function () {
    /*
     * Slug undangan terhapus masih memegang tempat sampai retensi 30
     * hari membuangnya — kalau dipakai ulang sekarang, tautan lama yang
     * sudah tersebar akan menunjuk undangan orang lain.
     */
    $order = pesananSiap();
    Invitation::where('slug', 'sage-arch')->firstOrFail()->delete();

    buat($order, ['slug' => 'sage-arch'])->assertSessionHasErrors('slug');
});

it('menolak tema di luar jangkauan paket', function () {
    $luxe = Theme::where('slug', 'gold-luxe')->firstOrFail();
    $order = pesananSiap(['package_id' => Package::where('slug', 'basic')->value('id')]);

    buat($order, ['theme_id' => $luxe->id])->assertSessionHasErrors('slug');

    expect($order->fresh()->invitation)->toBeNull();
});

it('tetap menemukan versi terbit walau ada draf yang lebih baru', function () {
    /*
     * ->published()->latestOfMany('version') mengambil MAX(version) dari
     * SELURUH versi lalu baru menyaring statusnya, sehingga tema yang
     * sedang digarap draf v2 kehilangan versi terbitnya sama sekali:
     * hilang dari daftar tema di editor undangan, dan tidak bisa dipakai
     * undangan baru — padahal v1-nya masih terbit dan dipakai tamu.
     *
     * Mulai menggarap versi berikutnya tidak boleh menarik tema itu dari
     * peredaran.
     */
    $terbit = $this->sage->versions()->where('status', VersionStatus::Published)->firstOrFail();

    $this->sage->versions()->create([
        'version' => $terbit->version + 1,
        'status' => VersionStatus::Draft,
        'config' => $terbit->config,
    ]);

    expect($this->sage->fresh()->publishedVersion?->id)->toBe($terbit->id);

    $order = pesananSiap();
    buat($order)->assertRedirect();

    expect($order->fresh()->invitation->theme_version_id)->toBe($terbit->id);
});

it('menolak tema yang belum punya versi terbit', function () {
    $draf = Theme::factory()->create(['tier' => $this->sage->tier]);
    $order = pesananSiap();

    buat($order, ['theme_id' => $draf->id])->assertSessionHasErrors('slug');

    expect($order->fresh()->invitation)->toBeNull();
});

it('menolak pesanan yang sudah punya undangan', function () {
    $order = pesananSiap(['invitation_id' => Invitation::where('slug', 'sage-arch')->value('id')]);

    buat($order, ['slug' => 'alamat-lain'])->assertSessionHasErrors('slug');
});

it('tidak membuat apa pun saat pembuatan gagal', function () {
    // Transaksi: jangan sampai undangan ada tapi pesanan tidak tertaut.
    $sebelum = Invitation::count();
    $order = pesananSiap();

    buat($order, ['slug' => 'sage-arch']);

    expect(Invitation::count())->toBe($sebelum);
});

// ----------------------------------------------------------- otorisasi

it('menolak editor yang bukan admin', function () {
    $order = pesananSiap();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.orders.invitation.store', $order), [
            'event_type_id' => $this->wedding->id,
            'theme_id' => $this->sage->id,
            'slug' => 'dewi-fajar',
        ])
        ->assertForbidden();

    expect($order->fresh()->invitation)->toBeNull();
});

it('menolak tamu yang belum masuk', function () {
    $order = pesananSiap();

    $this->post(route('admin.orders.invitation.store', $order), [])
        ->assertRedirect(route('login'));
});
