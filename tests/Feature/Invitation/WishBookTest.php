<?php

declare(strict_types=1);

use App\Models\Invitation;
use App\Models\Order;
use App\Models\Rsvp;
use App\Models\User;
use App\Services\Invitation\WishBook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();

    // Buku yang dirender tersimpan ke disk; tanpa ini pengujian
    // meninggalkan PDF di storage/app/private.
    Storage::fake(WishBook::DISK);

    $this->undangan = Invitation::where('slug', 'sage-arch')->firstOrFail();
    $this->pesanan = Order::factory()->create();
    $this->pesanan->client->forceFill(['phone' => '6281234567890'])->save();
    $this->undangan->forceFill([
        'order_id' => $this->pesanan->id,
        'published_at' => now()->subWeek(),
    ])->save();

    // Undangan demo sudah berisi ucapan dari seeder.
    Rsvp::where('invitation_id', $this->undangan->id)->delete();
});

/** Satu ucapan dengan keadaan tertentu. */
function ucapanBuku(Invitation $inv, string $nama, ?string $pesan, bool $disetujui = true): Rsvp
{
    return Rsvp::factory()->for($inv)->create([
        'name' => $nama,
        'message' => $pesan,
        'is_approved' => $disetujui,
    ]);
}

function buku(): WishBook
{
    return app(WishBook::class);
}

// --------------------------------------------------------------- apa isinya

it('hanya memuat ucapan yang sudah disetujui', function () {
    /*
     * Bukan sekadar cerminan halaman undangan: berkas ini dibuat untuk
     * disimpan dan dicetak, dan itu tidak bisa ditarik kembali.
     */
    ucapanBuku($this->undangan, 'Budi', 'Selamat berbahagia');
    ucapanBuku($this->undangan, 'Penyusup', 'Belum dimoderasi', disetujui: false);

    $isi = buku()->wishes($this->undangan);

    expect($isi)->toHaveCount(1)
        ->and($isi[0]['name'])->toBe('Budi');
});

it('melewatkan balasan tanpa pesan', function () {
    ucapanBuku($this->undangan, 'Citra', 'Turut berbahagia');
    ucapanBuku($this->undangan, 'Dedi', null);
    ucapanBuku($this->undangan, 'Eka', '');

    expect(buku()->wishes($this->undangan))->toHaveCount(1);
});

it('mengurutkan secara kronologis, bukan urutan halaman', function () {
    /*
     * Di halaman undangan yang terbaru di atas dan yang dipaku lebih
     * dulu lagi; sebuah buku dibaca dari awal.
     */
    ucapanBuku($this->undangan, 'Pertama', 'Datang duluan');
    $dipaku = ucapanBuku($this->undangan, 'Kedua', 'Datang belakangan');
    $dipaku->forceFill(['is_pinned' => true])->save();
    ucapanBuku($this->undangan, 'Ketiga', 'Paling akhir');

    expect(collect(buku()->wishes($this->undangan))->pluck('name')->all())
        ->toBe(['Pertama', 'Kedua', 'Ketiga']);
});

it('tidak mencampur ucapan undangan lain', function () {
    $lain = Invitation::where('slug', '!=', 'sage-arch')->firstOrFail();
    Rsvp::where('invitation_id', $lain->id)->delete();
    ucapanBuku($lain, 'Tetangga', 'Bukan punya kita');
    ucapanBuku($this->undangan, 'Punya Kita', 'Ini yang benar');

    expect(collect(buku()->wishes($this->undangan))->pluck('name')->all())
        ->toBe(['Punya Kita']);
});

// ------------------------------------------------------------------ halaman

it('mencetak nama, pesan dan judul ke halaman', function () {
    ucapanBuku($this->undangan, 'Bapak Hartono', 'Semoga menjadi keluarga sakinah');

    $html = view('pdf.wish-book', [
        'title' => $this->undangan->title,
        'date' => '26 April 2027',
        'wishes' => buku()->wishes($this->undangan),
    ])->render();

    expect($html)
        // e(): judul demo memuat "&", dan Blade benar meloloskannya.
        ->toContain(e($this->undangan->title))
        ->toContain('Bapak Hartono')
        ->toContain('Semoga menjadi keluarga sakinah')
        ->toContain('1 ucapan dari para tamu');
});

it('meloloskan karakter HTML di dalam ucapan', function () {
    // Pesan ditulis tamu; dompdf memasak HTML, jadi tanda kurung sudut
    // yang lolos akan merusak tata letak atau hilang diam-diam.
    ucapanBuku($this->undangan, 'Tamu <b>Usil</b>', 'Selamat <script>alert(1)</script>');

    $html = view('pdf.wish-book', [
        'title' => 'Uji', 'date' => null, 'wishes' => buku()->wishes($this->undangan),
    ])->render();

    expect($html)->not->toContain('<script>')
        ->and($html)->toContain('&lt;script&gt;');
});

it('membuang emoji yang tidak bisa digambar fontnya', function () {
    /*
     * Dompdf hanya membawa DejaVu. Titik kode di luar BMP tidak keluar
     * sebagai kotak kosong yang sopan — pasangan surrogate-nya tergambar
     * sebagai dua glif sampah di tengah kalimat.
     */
    ucapanBuku($this->undangan, 'Mas Bagus 🎉', 'Selamat ya! 👰🤵 Semoga langgeng — sampai tua.');

    $isi = buku()->wishes($this->undangan);

    expect($isi[0]['name'])->toBe('Mas Bagus')
        ->and($isi[0]['message'])->toBe('Selamat ya! Semoga langgeng — sampai tua.');
});

it('mempertahankan aksen dan tanda baca yang ada fontnya', function () {
    ucapanBuku($this->undangan, 'Déwi Anggraéni', 'Barakallahu — semoga sakinah.');

    $isi = buku()->wishes($this->undangan);

    expect($isi[0]['name'])->toBe('Déwi Anggraéni')
        ->and($isi[0]['message'])->toBe('Barakallahu — semoga sakinah.');
});

it('menghasilkan berkas PDF yang sah', function () {
    ucapanBuku($this->undangan, 'Fitri', 'Selamat ya');

    $isi = buku()->render($this->undangan)->output();

    expect(substr($isi, 0, 5))->toBe('%PDF-')
        ->and(strlen($isi))->toBeGreaterThan(1000);
});

it('memberi nama berkas yang mengandung slug', function () {
    expect(buku()->filename($this->undangan))
        ->toStartWith('buku-ucapan-sage-arch-')
        ->toEndWith('.pdf');
});

// -------------------------------------------------------------------- admin

it('mengunduhkan buku ucapan untuk admin', function () {
    ucapanBuku($this->undangan, 'Gilang', 'Barakallah');

    $this->actingAs(User::factory()->create())
        ->get(route('admin.wish-book', $this->undangan))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

it('menolak tamu tak masuk untuk unduhan admin', function () {
    $this->get(route('admin.wish-book', $this->undangan))->assertRedirect(route('login'));
});

it('menyembunyikan tombol admin saat belum ada ucapan', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.guests.index', $this->undangan))
        ->assertInertia(fn (Assert $page) => $page->where('invitation.wish_book_url', null));
});

it('menampilkan tombol admin begitu ada ucapan disetujui', function () {
    ucapanBuku($this->undangan, 'Hana', 'Selamat');

    $this->actingAs(User::factory()->create())
        ->get(route('admin.guests.index', $this->undangan))
        ->assertInertia(fn (Assert $page) => $page->where(
            'invitation.wish_book_url',
            route('admin.wish-book', $this->undangan),
        ));
});

// ----------------------------------------------------------------- customer

it('memberi tautan bertanda tangan setelah customer lolos', function () {
    cekPesanan($this->pesanan)->assertInertia(fn (Assert $page) => $page
        ->where('order.wish_book_url', fn (?string $url) => $url !== null
            && str_contains($url, 'signature=')));
});

/** Masuk ke halaman cek pesanan sebagai customer. */
function cekPesanan(Order $order)
{
    return test()->post(route('order.track.lookup'), [
        'code' => $order->code,
        'phone' => '081234567890',
    ]);
}

it('tidak memberi tautan sebelum undangan terbit', function () {
    $this->undangan->forceFill(['published_at' => null])->save();

    cekPesanan($this->pesanan)->assertInertia(fn (Assert $page) => $page
        ->where('order.wish_book_url', null));
});

it('menolak tautan tanpa tanda tangan', function () {
    // Kode pesanan pendek dan bisa ditebak; tanda tangannya yang menjaga.
    $this->get(route('order.track.wish-book', $this->pesanan))->assertForbidden();
});

it('menolak tautan yang sudah lewat waktu', function () {
    $url = URL::temporarySignedRoute(
        'order.track.wish-book',
        now()->addHours(2),
        ['order' => $this->pesanan->code],
    );

    $this->travel(3)->hours();

    $this->get($url)->assertForbidden();
});

it('mengunduhkan buku ucapan lewat tautan bertanda tangan', function () {
    ucapanBuku($this->undangan, 'Indah', 'Selamat menempuh hidup baru');

    $url = URL::temporarySignedRoute(
        'order.track.wish-book',
        now()->addHours(2),
        ['order' => $this->pesanan->code],
    );

    $this->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
});

it('menolak unduhan untuk pesanan tanpa undangan terbit', function () {
    $this->undangan->forceFill(['published_at' => null])->save();

    $url = URL::temporarySignedRoute(
        'order.track.wish-book',
        now()->addHours(2),
        ['order' => $this->pesanan->code],
    );

    $this->get($url)->assertNotFound();
});
