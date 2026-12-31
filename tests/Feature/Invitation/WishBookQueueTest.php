<?php

declare(strict_types=1);

use App\Jobs\RenderWishBook;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Rsvp;
use App\Models\User;
use App\Services\Invitation\WishBook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

/*
 * Dompdf naik kuadratik terhadap jumlah ucapan — 1000 ucapan 27,8 detik
 * dan 2000 ucapan 101,7 detik pada mesin pengembangan, beberapa kali itu
 * pada vCPU bersama. Di dalam permintaan, satu unduhan mengunci satu
 * worker FPM selama menit-menitan lalu tetap gagal di batas waktu nginx.
 */

/** Cukup untuk melewati ambang pengujian, bukan ambang produksi. */
const AMBANG_UJI = 4;

beforeEach(function () {
    $this->seed();
    Storage::fake(WishBook::DISK);

    /*
     * Ambangnya diturunkan, bukan dipenuhi dengan 150 baris sungguhan.
     * Yang diuji di sini adalah percabangannya — sinkron, antrean, atau
     * ambil dari simpanan — dan itu tidak bertambah yakin karena
     * datanya besar. Dengan data sungguhan, satu berkas pengujian ini
     * merender belasan PDF 150 ucapan dan menghabiskan memori proses
     * Pest sampai berkas pengujian lain yang jatuh lebih dulu.
     */
    config(['undanganku.wish_book_queue_threshold' => AMBANG_UJI]);

    $this->undangan = Invitation::where('slug', 'sage-arch')->firstOrFail();
    $this->pesanan = Order::factory()->create();
    $this->pesanan->client->forceFill(['phone' => '6281234567890'])->save();
    $this->undangan->forceFill([
        'order_id' => $this->pesanan->id,
        'published_at' => now()->subWeek(),
    ])->save();

    Rsvp::where('invitation_id', $this->undangan->id)->delete();
});

/** Sekian ucapan disetujui, siap masuk buku. */
function ucapanSebanyak(Invitation $inv, int $jumlah): void
{
    Rsvp::factory()->count($jumlah)->for($inv)->create([
        'message' => 'Selamat menempuh hidup baru, semoga samawa.',
        'is_approved' => true,
    ]);
}

function bukuAntrean(): WishBook
{
    return app(WishBook::class);
}

function tautanCustomer(Order $order): string
{
    return URL::temporarySignedRoute(
        'order.track.wish-book',
        now()->addHours(2),
        ['order' => $order->code],
    );
}

// ------------------------------------------------------------ di bawah ambang

it('masih merender buku kecil di dalam permintaan', function () {
    /*
     * Di bawah ambang, menunggu antrean hanya menukar satu detik
     * menunggu dengan satu halaman tunggu dan satu kali muat ulang.
     */
    Queue::fake();
    ucapanSebanyak($this->undangan, AMBANG_UJI - 1);

    $this->actingAs(User::factory()->create())
        ->get(route('admin.wish-book', $this->undangan))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    Queue::assertNotPushed(RenderWishBook::class);
});

it('menyimpan juga buku kecil supaya tidak dirender dua kali', function () {
    ucapanSebanyak($this->undangan, AMBANG_UJI - 1);

    $admin = User::factory()->create();
    $this->actingAs($admin)->get(route('admin.wish-book', $this->undangan))->assertOk();

    expect(Storage::disk(WishBook::DISK)->exists(bukuAntrean()->path($this->undangan)))->toBeTrue();
});

// ------------------------------------------------------------- di atas ambang

it('tidak merender buku besar di dalam permintaan', function () {
    Queue::fake();
    ucapanSebanyak($this->undangan, AMBANG_UJI);

    $this->actingAs(User::factory()->create())
        ->get(route('admin.wish-book', $this->undangan))
        ->assertStatus(202)
        ->assertSee('Menyiapkan buku ucapan', escape: false);

    Queue::assertPushed(RenderWishBook::class);
});

it('mengirimkan berkasnya begitu job selesai', function () {
    ucapanSebanyak($this->undangan, AMBANG_UJI);
    $admin = User::factory()->create();

    // Klik pertama: belum ada apa-apa, rendernya diantrekan.
    $this->actingAs($admin)->get(route('admin.wish-book', $this->undangan))->assertStatus(202);

    // Antreannya jalan (tanpa Queue::fake, job sudah dikerjakan sinkron
    // oleh driver pengujian — di sini dipanggil langsung agar jelas).
    (new RenderWishBook($this->undangan->id, bukuAntrean()->fingerprint($this->undangan)))
        ->handle(bukuAntrean());

    $this->actingAs($admin)->get(route('admin.wish-book', $this->undangan))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

it('tidak mengantrekan job kedua untuk isi yang sama', function () {
    // ShouldBeUniqueUntilProcessing: dua orang menekan tombol bersamaan
    // tidak perlu merender berkas yang sama dua kali.
    Queue::fake();
    ucapanSebanyak($this->undangan, AMBANG_UJI);

    $admin = User::factory()->create();
    $this->actingAs($admin)->get(route('admin.wish-book', $this->undangan))->assertStatus(202);
    $this->actingAs($admin)->get(route('admin.wish-book', $this->undangan))->assertStatus(202);

    Queue::assertPushed(RenderWishBook::class, 1);
});

// --------------------------------------------------------------- sidik jari

it('membuat berkas baru saat ada ucapan baru disetujui', function () {
    ucapanSebanyak($this->undangan, AMBANG_UJI - 1);

    $sebelum = bukuAntrean()->path($this->undangan);
    bukuAntrean()->store($this->undangan);

    ucapanSebanyak($this->undangan, 1);
    $sesudah = bukuAntrean()->path($this->undangan);

    expect($sesudah)->not->toBe($sebelum)
        ->and(bukuAntrean()->siap($this->undangan))->toBeFalse();
});

it('membuang berkas dari isi yang sudah lewat', function () {
    /*
     * Berkas dari sidik jari lama tidak akan pernah diminta lagi.
     * Tanpa ini, satu undangan yang ucapannya terus bertambah
     * meninggalkan satu PDF per perubahan.
     */
    ucapanSebanyak($this->undangan, AMBANG_UJI - 1);
    $lama = bukuAntrean()->store($this->undangan);

    ucapanSebanyak($this->undangan, 1);
    $baru = bukuAntrean()->store($this->undangan);

    $disk = Storage::disk(WishBook::DISK);

    expect($disk->exists($baru))->toBeTrue()
        ->and($disk->exists($lama))->toBeFalse()
        ->and($disk->files(dirname($baru)))->toHaveCount(1);
});

it('tidak merender ulang isi yang sudah tersimpan', function () {
    ucapanSebanyak($this->undangan, AMBANG_UJI - 1);

    $path = bukuAntrean()->store($this->undangan);
    $disk = Storage::disk(WishBook::DISK);
    $disk->put($path, 'bukan-pdf-asli');

    // store() kedua harus mengembalikan berkas yang ada, bukan menimpanya.
    bukuAntrean()->store($this->undangan);

    expect($disk->get($path))->toBe('bukan-pdf-asli');
});

// ---------------------------------------------------------------- keamanan

it('tidak menaruh buku di disk yang disajikan publik', function () {
    ucapanSebanyak($this->undangan, AMBANG_UJI - 1);
    Storage::fake('public');

    bukuAntrean()->store($this->undangan);

    expect(Storage::disk('public')->allFiles())->toBe([])
        ->and(config('filesystems.disks.'.WishBook::DISK.'.root'))
        ->not->toBe(config('filesystems.disks.public.root'));
});

// ---------------------------------------------------------------- customer

it('memberi halaman tunggu kepada customer, bukan pengalihan', function () {
    /*
     * Halaman lacak di-render lewat POST dan tautan ini bertanda tangan.
     * Pengalihan ke /cek-pesanan berarti customer harus mengetik ulang
     * kode dan nomornya.
     */
    Queue::fake();
    ucapanSebanyak($this->undangan, AMBANG_UJI);

    $this->get(tautanCustomer($this->pesanan))
        ->assertStatus(202)
        ->assertSee('Menyiapkan buku ucapan', escape: false)
        ->assertDontSee('Location');

    Queue::assertPushed(RenderWishBook::class);
});

it('menunjuk muat ulang ke tautan bertanda tangan yang sama', function () {
    // Tanpa tanda tangannya, muat ulang otomatis akan kena 403.
    Queue::fake();
    ucapanSebanyak($this->undangan, AMBANG_UJI);

    $url = tautanCustomer($this->pesanan);

    $this->get($url)->assertStatus(202)->assertSee('signature=', escape: false);
});

// ------------------------------------------------------------------- ambang

it('memakai angka bawaan kalau config tidak diisi', function () {
    /*
     * Pengujian di berkas ini menurunkan ambangnya; yang berlaku di
     * produksi tetap harus angka yang diukur, bukan angka pengujian.
     */
    config(['undanganku.wish_book_queue_threshold' => null]);
    expect(bukuAntrean()->ambang())->toBe(WishBook::AMBANG_ANTREAN);

    // WISH_BOOK_QUEUE_THRESHOLD= yang kosong di .env terbaca sebagai ''.
    config(['undanganku.wish_book_queue_threshold' => '']);
    expect(bukuAntrean()->ambang())->toBe(WishBook::AMBANG_ANTREAN);

    // Nol berarti tidak diisi, bukan "antrekan semuanya".
    config(['undanganku.wish_book_queue_threshold' => 0]);
    expect(bukuAntrean()->ambang())->toBe(WishBook::AMBANG_ANTREAN);
});

it('mengikuti ambang dari config', function () {
    // Satu inti bersama butuh angka lebih rendah daripada dua inti.
    config(['undanganku.wish_book_queue_threshold' => 2]);
    ucapanSebanyak($this->undangan, 2);

    expect(bukuAntrean()->perluAntrean($this->undangan))->toBeTrue();

    config(['undanganku.wish_book_queue_threshold' => 99]);

    expect(bukuAntrean()->perluAntrean($this->undangan))->toBeFalse();
});
