<?php

declare(strict_types=1);

use App\Enums\MagicLinkType;
use App\Enums\OrderStatus;
use App\Models\Invitation;
use App\Models\Order;
use App\Services\Invitation\IssueMagicLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function portal(OrderStatus $status = OrderStatus::WaitingData): array
{
    $invitation = Invitation::factory()->create();
    $order = Order::factory()->create(['invitation_id' => $invitation->id, 'status' => $status]);
    $link = app(IssueMagicLink::class)->handle($invitation, MagicLinkType::DataIntake);

    return [$invitation, $order, $link->token];
}

it('menampilkan wizard delapan langkah', function () {
    [, , $token] = portal();

    $this->get("/isi/{$token}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Portal/Intake')
            ->has('steps', 8)
            ->where('locked', false));
});

it('menerima isian setengah jadi saat autosave', function () {
    [$invitation, , $token] = portal();

    // Nama lengkap sengaja kosong: customer belum selesai mengetik, dan
    // memblokirnya di sini akan membuat mereka kembali ke WhatsApp.
    $this->patchJson("/isi/{$token}", [
        'step' => 'persons',
        'payload' => ['persons' => [
            ['role' => 'bride', 'nickname' => 'Erna', 'full_name' => ''],
            ['role' => 'groom', 'nickname' => '', 'full_name' => ''],
        ]],
    ])->assertNoContent();

    expect($invitation->persons()->count())->toBe(2);
});

it('melaporkan kelengkapan di header', function () {
    [, , $token] = portal();

    $this->patchJson("/isi/{$token}", ['step' => 'settings', 'payload' => ['locale' => 'id']])
        ->assertNoContent()
        ->assertHeader('X-Intake-Completeness', '5/8');
});

it('tetap menolak tipe yang salah saat autosave', function () {
    [, , $token] = portal();

    $this->patchJson("/isi/{$token}", [
        'step' => 'persons',
        'payload' => ['persons' => [['role' => 'bukan-peran', 'nickname' => 'Erna']]],
    ])->assertStatus(422);
});

it('menyimpan acara dan menandai satu acara utama', function () {
    [$invitation, , $token] = portal();

    $this->patchJson("/isi/{$token}", [
        'step' => 'events',
        'payload' => ['events' => [
            ['key' => 'akad', 'name' => 'Akad', 'starts_at' => '2027-06-01T09:00',
                'timezone' => 'Asia/Jakarta', 'venue_name' => 'Masjid', 'is_primary' => true],
            ['key' => 'resepsi', 'name' => 'Resepsi', 'starts_at' => '2027-06-01T11:00',
                'timezone' => 'Asia/Jakarta', 'venue_name' => 'Gedung', 'is_primary' => true],
        ]],
    ])->assertNoContent();

    // Dua-duanya dikirim sebagai utama; hanya yang pertama yang diterima,
    // karena ada partial unique index dan hitung mundur hanya baca satu.
    expect($invitation->events()->where('is_primary', true)->count())->toBe(1)
        ->and($invitation->events()->where('is_primary', true)->first()->key)->toBe('akad');
});

it('melewati baris acara yang tanggalnya belum diisi', function () {
    [$invitation, , $token] = portal();

    $this->patchJson("/isi/{$token}", [
        'step' => 'events',
        'payload' => ['events' => [
            ['key' => 'akad', 'name' => 'Akad', 'starts_at' => '2027-06-01T09:00',
                'timezone' => 'Asia/Jakarta', 'venue_name' => 'Masjid'],
            ['key' => 'resepsi', 'name' => 'Resepsi', 'starts_at' => '', 'venue_name' => ''],
        ]],
    ])->assertNoContent();

    // starts_at tidak boleh null di database; baris yang masih diketik
    // tidak boleh membuat autosave gagal.
    expect($invitation->events()->count())->toBe(1);
});

it('menghapus baris yang dibuang customer', function () {
    [$invitation, , $token] = portal();

    $kirim = fn (array $stories) => $this->patchJson("/isi/{$token}", [
        'step' => 'story',
        'payload' => ['stories' => $stories],
    ]);

    $kirim([['title' => 'Bertemu'], ['title' => 'Lamaran']])->assertNoContent();
    expect($invitation->stories()->count())->toBe(2);

    $kirim([['title' => 'Bertemu']])->assertNoContent();
    expect($invitation->stories()->count())->toBe(1);
});

it('menolak kirim saat data wajib belum lengkap', function () {
    [, $order, $token] = portal();

    $this->post("/isi/{$token}/kirim")->assertSessionHasErrors('submit');

    expect($order->fresh()->status)->toBe(OrderStatus::WaitingData);
});

it('memindahkan pesanan saat data lengkap dikirim', function () {
    Storage::fake('public');
    [$invitation, $order, $token] = portal();

    $invitation->persons()->createMany([
        ['role' => 'bride', 'full_name' => 'Erna Sri', 'nickname' => 'Erna', 'sort_order' => 0],
        ['role' => 'groom', 'full_name' => 'Dimas Aji', 'nickname' => 'Dimas', 'sort_order' => 1],
    ]);
    $invitation->events()->create([
        'key' => 'resepsi', 'name' => 'Resepsi', 'is_primary' => true,
        'starts_at' => now()->addMonths(6), 'timezone' => 'Asia/Jakarta', 'venue_name' => 'Gedung',
    ]);
    $invitation->media()->create([
        'type' => 'image', 'collection' => 'cover', 'disk' => 'public',
        'path' => 'x.jpg', 'variants' => [], 'bytes' => 10,
    ]);

    $this->post("/isi/{$token}/kirim")->assertRedirect();

    expect($order->fresh()->status)->toBe(OrderStatus::DataReceived);
});

it('mencatat pengiriman sebagai tindakan customer, bukan admin', function () {
    [$invitation, $order, $token] = portal();

    $invitation->persons()->createMany([
        ['role' => 'bride', 'full_name' => 'Erna Sri', 'nickname' => 'Erna', 'sort_order' => 0],
        ['role' => 'groom', 'full_name' => 'Dimas Aji', 'nickname' => 'Dimas', 'sort_order' => 1],
    ]);
    $invitation->events()->create([
        'key' => 'resepsi', 'name' => 'Resepsi', 'is_primary' => true,
        'starts_at' => now()->addMonths(6), 'timezone' => 'Asia/Jakarta', 'venue_name' => 'Gedung',
    ]);
    $invitation->media()->create([
        'type' => 'image', 'collection' => 'cover', 'disk' => 'public',
        'path' => 'x.jpg', 'variants' => [], 'bytes' => 10,
    ]);

    $this->post("/isi/{$token}/kirim");

    $event = $order->events()->latest('id')->first();

    expect($event->actor_type->value)->toBe('client')
        ->and($event->actor_id)->toBeNull();
});

it('mengunci portal setelah data diterima', function () {
    [, , $token] = portal(OrderStatus::DataReceived);

    $this->get("/isi/{$token}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('locked', true));

    $this->patchJson("/isi/{$token}", ['step' => 'settings', 'payload' => ['locale' => 'en']])
        ->assertRedirect();
});

it('menghormati batas foto paket', function () {
    Queue::fake();
    Storage::fake('public');

    [$invitation, $order, $token] = portal();
    $order->package->forceFill(['max_photos' => 2])->save();

    $this->post("/isi/{$token}/media", [
        'collection' => 'gallery',
        'files' => [
            UploadedFile::fake()->image('a.jpg', 1200, 1200),
            UploadedFile::fake()->image('b.jpg', 1200, 1200),
            UploadedFile::fake()->image('c.jpg', 1200, 1200),
        ],
    ])->assertSessionHasErrors('files');

    expect($invitation->media()->count())->toBe(0);
});

it('menolak foto yang terlalu kecil', function () {
    Storage::fake('public');
    [, , $token] = portal();

    // Foto di bawah 800 px akan pecah saat dipakai sebagai sampul.
    $this->post("/isi/{$token}/media", [
        'collection' => 'cover',
        'files' => [UploadedFile::fake()->image('kecil.jpg', 400, 400)],
    ])->assertSessionHasErrors('files.0');
});

it('mengganti sampul lama saat sampul baru diunggah', function () {
    Queue::fake();
    Storage::fake('public');

    [$invitation, , $token] = portal();

    foreach (['satu.jpg', 'dua.jpg'] as $nama) {
        $this->post("/isi/{$token}/media", [
            'collection' => 'cover',
            'files' => [UploadedFile::fake()->image($nama, 1200, 1600)],
        ])->assertRedirect();
    }

    expect($invitation->media()->where('collection', 'cover')->count())->toBe(1);
});

it('mengimpor tamu dari portal', function () {
    [$invitation, , $token] = portal();

    $this->post("/isi/{$token}/tamu", ['raw' => "Budi Santoso\nSiti Aminah, 08123456789, 2"])
        ->assertRedirect();

    expect($invitation->guests()->count())->toBe(2);
});

it('tetap bisa diisi sebelum pesanan masuk tahap menunggu data', function (OrderStatus $status) {
    [, , $token] = portal($status);

    // Customer yang membuka tautannya lebih awal belum mengisi apa pun;
    // menguncinya di sini mengembalikan mereka ke WhatsApp.
    $this->get("/isi/{$token}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('locked', false));
})->with([OrderStatus::Inquiry, OrderStatus::Paid]);
