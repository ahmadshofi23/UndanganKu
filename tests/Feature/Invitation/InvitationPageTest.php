<?php

declare(strict_types=1);

use App\Enums\InvitationStatus;
use App\Jobs\ProcessInvitationMedia;
use App\Models\Guest;
use App\Models\Invitation;
use App\Services\Media\ImageProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;

uses(RefreshDatabase::class);

beforeEach(function () {
    /*
     * Seeder demo memakai now()->addMonths(4), jadi tanggal acaranya
     * bergerak tiap hari. Tanpa membekukan waktu, assertion apa pun atas
     * tanggal hanya lulus di sekitar hari test itu ditulis — dan gagal
     * tiba-tiba di hari lain tanpa ada kode yang berubah.
     */
    $this->travelTo('2026-12-26 09:00:00');

    $this->seed();
    $this->invitation = Invitation::where('slug', 'sage-arch')->firstOrFail();
});

it('menampilkan undangan yang sudah terbit', function () {
    $this->get('/sage-arch')
        ->assertOk()
        ->assertSee('Ayu', escape: false)
        ->assertSee('Rizky', escape: false);
});

it('mencocokkan slug tanpa memandang huruf besar kecil', function () {
    // Pesaing memakai /Erna-Dimas di tautan tapi /erna-dimas di og:url —
    // slug harus cocok keduanya.
    $this->get('/SAGE-ARCH')->assertOk();
    $this->get('/Sage-Arch')->assertOk();
});

it('melarang pengindeksan mesin pencari', function () {
    $this->get('/sage-arch')->assertSee('name="robots" content="noindex, nofollow"', escape: false);
});

it('menaruh og:image dan og:description di HTML awal', function () {
    // Perayap WhatsApp tidak menjalankan JavaScript, jadi meta harus sudah ada
    // sebelum JS apa pun berjalan (dokumen 10 §1).
    $response = $this->get('/sage-arch');

    $response->assertSee('property="og:image"', escape: false)
        ->assertSee('property="og:description" content="Senin, 26 April 2027"', escape: false)
        ->assertSee('property="og:title"', escape: false);
});

it('memakai canonical tanpa parameter to', function () {
    $this->get('/sage-arch?to=Ahmad%20Shofi')
        ->assertSee('rel="canonical" href="'.url('/sage-arch').'"', escape: false)
        ->assertDontSee('canonical" href="'.url('/sage-arch?to='), escape: false);
});

it('menyapa tamu dengan nama mentah dari parameter to', function () {
    $this->get('/sage-arch?to=Ahmad+Shofi')->assertSee('Ahmad Shofi');
});

it('menyapa tamu terdaftar memakai tokennya', function () {
    $guest = Guest::factory()->for($this->invitation)->create(['name' => 'Bapak Camat Cibiru']);

    $this->get("/sage-arch?to={$guest->token}")
        ->assertOk()
        ->assertSee('Bapak Camat Cibiru')
        // Token ikut ditanam di <body> supaya RSVP bisa ditautkan ke tamu ini.
        // Bukan kebocoran: tamu tersebut sudah memegangnya di URL.
        ->assertSee('data-guest-token="'.$guest->token.'"', escape: false);
});

it('tidak membocorkan token tamu lain', function () {
    $tamu = Guest::factory()->for($this->invitation)->create();
    $lain = Guest::factory()->for($this->invitation)->create();

    $this->get("/sage-arch?to={$tamu->token}")
        ->assertOk()
        ->assertDontSee($lain->token)
        ->assertDontSee($lain->name);
});

it('memakai sapaan baku bila parameter to kosong', function () {
    $this->get('/sage-arch')->assertSee('Tamu Undangan');
});

it('tidak pernah merender nama tamu mentah sebagai HTML', function () {
    $this->get('/sage-arch?to='.urlencode('<script>alert(1)</script>'))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', escape: false);
});

it('memberi 404 untuk slug yang tidak ada', function () {
    $this->get('/slug-yang-tidak-pernah-ada')->assertNotFound();
});

it('menyembunyikan undangan yang belum terbit', function (InvitationStatus $status) {
    $this->invitation->forceFill(['status' => $status])->save();

    $this->get('/sage-arch')->assertNotFound();
})->with([
    InvitationStatus::Draft,
    InvitationStatus::InProgress,
    InvitationStatus::InReview,
]);

it('memberi 410 dan halamannya sendiri untuk undangan kedaluwarsa', function () {
    $this->invitation->forceFill(['expires_at' => now()->subDay()])->save();

    $this->get('/sage-arch')
        ->assertStatus(410)
        ->assertSee('Masa aktif undangan ini telah berakhir');
});

it('tidak pernah mengirim nomor rekening di HTML awal', function () {
    // Nomor rekening hanya boleh lewat endpoint /hadiah (dokumen 12 §6).
    $number = $this->invitation->gifts()->whereNotNull('account_number')->first()?->account_number;

    expect($number)->not->toBeNull();

    $this->get('/sage-arch')->assertDontSee($number);
});

it('memuat hanya satu berkas CSS dan satu berkas JS', function () {
    /*
     * Dipaksa membaca manifest, bukan server dev. Tanpa ini, test gagal
     * di mesin siapa pun yang sedang menjalankan `npm run dev`: @vite
     * ikut menyisipkan klien HMR, jadi berkas JS-nya jadi dua.
     */
    Vite::useHotFile(storage_path('framework/testing/hot-yang-tidak-ada'));

    $html = $this->get('/sage-arch')->getContent();

    expect(substr_count($html, 'rel="stylesheet"'))->toBe(1)
        ->and(substr_count($html, '<script type="module"'))->toBe(1);
});

it('tetap bisa dibaca tanpa JavaScript', function () {
    // Bila bundle gagal dimuat, isi undangan tidak boleh ikut hilang.
    $this->get('/sage-arch')->assertSee('<noscript>', escape: false);
});

// -------------------------------------------------------------- gambar

it('menyajikan srcset WebP setelah media diproses', function () {
    Storage::fake('public');

    $cover = $this->invitation->media()->where('collection', 'cover')->firstOrFail();

    $image = imagecreatetruecolor(1600, 2000);
    ob_start();
    imagejpeg($image, null, 85);
    Storage::disk('public')->put($cover->path, (string) ob_get_clean());
    imagedestroy($image);

    (new ProcessInvitationMedia($cover->id))
        ->handle(app(ImageProcessor::class));

    $this->get('/sage-arch')
        ->assertOk()
        ->assertSee('cover-800.webp', escape: false)
        ->assertSee('400w', escape: false)
        ->assertSee('1200w', escape: false);
});

it('menyajikan berkas asli selama varian belum dibuat', function () {
    // Media yang baru diunggah belum punya varian. Halaman harus tetap benar
    // — hanya belum hemat — bukan menampilkan gambar rusak.
    $cover = $this->invitation->media()->where('collection', 'cover')->firstOrFail();

    expect($cover->isProcessed())->toBeFalse();

    $this->get('/sage-arch')
        ->assertOk()
        ->assertSee('cover.jpg', escape: false)
        ->assertDontSee('srcset=', escape: false);
});

it('memakai gambar OG khusus bila sudah dibuat', function () {
    $this->invitation->forceFill(['og_image_path' => 'undangan/1/og-123.jpg'])->save();

    $this->get('/sage-arch')->assertSee('og-123.jpg', escape: false);
});
