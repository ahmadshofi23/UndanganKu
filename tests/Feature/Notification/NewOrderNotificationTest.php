<?php

declare(strict_types=1);

use App\Events\OrderPlaced;
use App\Listeners\SendNewOrderNotification;
use App\Mail\AdminOrderNotification;
use App\Models\Order;
use App\Models\Package;
use App\Models\Theme;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->package = Package::active()->orderBy('sort_order')->firstOrFail();
    config()->set('undanganku.admin_email', 'admin@undanganku.test');
    Mail::fake();
});

function isiPesanan(array $override = []): array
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

/** Kirim formulir pesanan seperti pelanggan di etalase. */
function pesan(array $override = [])
{
    // assertRedirect() saja juga lolos untuk kegagalan validasi, dan
    // pesanan yang tidak pernah dibuat akan terbaca sebagai "tidak ada
    // surat terkirim" — kegagalan yang menyesatkan.
    return test()->post(route('order.store'), isiPesanan($override))
        ->assertSessionHasNoErrors();
}

// --------------------------------------------------------------- pengiriman

it('memberi tahu admin saat pesanan baru masuk', function () {
    pesan()->assertRedirect();

    Mail::assertQueued(
        AdminOrderNotification::class,
        fn (AdminOrderNotification $mail) => $mail->key === 'new_order'
            && $mail->hasTo('admin@undanganku.test'),
    );
});

it('memakai kode pesanan dan nama mempelai di subjeknya', function () {
    pesan()->assertRedirect();

    $order = Order::firstOrFail();

    Mail::assertQueued(AdminOrderNotification::class, function (AdminOrderNotification $mail) use ($order) {
        $subjek = $mail->envelope()->subject;

        // Nama mempelai belum ada undangannya, jadi jatuh ke nama pemesan.
        return str_contains($subjek, $order->code) && str_contains($subjek, 'Ahmad Shofi');
    });
});

it('membawa isian formulir ke dalam suratnya', function () {
    /*
     * Yang dicari admin saat membuka surat ini adalah apa yang ditulis
     * pelanggan, bukan ringkasan yang disusun ulang.
     */
    pesan(['notes' => 'Tolong pakai foto prewedding yang di pantai'])->assertRedirect();

    Mail::assertQueued(
        AdminOrderNotification::class,
        fn (AdminOrderNotification $mail) => str_contains((string) $mail->body, 'Erna')
            && str_contains((string) $mail->body, 'Dimas')
            && str_contains((string) $mail->body, 'foto prewedding yang di pantai'),
    );
});

it('hanya mengirim satu surat per pesanan', function () {
    pesan()->assertRedirect();

    Mail::assertQueuedCount(1);
});

it('tetap bekerja untuk pesanan tanpa catatan dan tanpa tema', function () {
    pesan()->assertRedirect();

    Mail::assertQueued(AdminOrderNotification::class);
});

// ------------------------------------------------------------- alamat admin

it('tidak mengirim apa-apa bila alamat admin belum diisi', function () {
    // Pemasangan baru belum tentu sudah mengatur ADMIN_EMAIL; pesanan
    // tidak boleh gagal karenanya.
    config()->set('undanganku.admin_email', '');

    pesan()->assertRedirect();

    Mail::assertNothingQueued();
    expect(Order::count())->toBe(1);
});

it('tidak mengirim apa-apa bila alamat admin bukan string', function () {
    config()->set('undanganku.admin_email', null);

    pesan()->assertRedirect();

    Mail::assertNothingQueued();
});

// ----------------------------------------------------------------- pemicunya

it('memicu peristiwa pesanan masuk', function () {
    Event::fake([OrderPlaced::class]);

    pesan()->assertRedirect();

    Event::assertDispatched(
        OrderPlaced::class,
        fn (OrderPlaced $e) => $e->order->code === Order::firstOrFail()->code
            && $e->event->note !== null,
    );
});

it('memicunya setelah pesanan benar-benar tersimpan', function () {
    /*
     * Pendengarnya berjalan di antrean: kalau peristiwanya dipicu di
     * dalam transaksi, pekerja di proses lain bisa membacanya sebelum
     * barisnya terlihat.
     */
    $terlihat = null;

    Event::listen(OrderPlaced::class, function (OrderPlaced $e) use (&$terlihat) {
        $terlihat = Order::query()->whereKey($e->order->id)->exists();
    });

    pesan()->assertRedirect();

    expect($terlihat)->toBeTrue();
});

it('mengantre, tidak menahan pelanggan menunggu', function () {
    // Pelanggan sedang menunggu diarahkan ke WhatsApp; surat tidak boleh
    // ikut dalam permintaan itu.
    expect(new SendNewOrderNotification)->toBeInstanceOf(ShouldQueue::class);
});

// -------------------------------------------------------------- isi suratnya

it('menampilkan nomor WhatsApp pelanggan di suratnya', function () {
    pesan()->assertRedirect();

    $order = Order::with('client')->firstOrFail();
    $html = (new AdminOrderNotification($order, 'new_order'))->render();

    // Langkah berikutnya admin hampir selalu menghubungi orangnya.
    expect($html)->toContain('6281234567890')
        ->and($html)->toContain('WhatsApp');
});

it('menampilkan tema dan alamat yang diminta bila ada', function () {
    $theme = Theme::where('slug', 'sage-arch')->firstOrFail();

    pesan(['theme_slug' => $theme->slug, 'requested_slug' => 'erna-dimas'])->assertRedirect();

    $html = (new AdminOrderNotification(Order::firstOrFail(), 'new_order'))->render();

    expect($html)->toContain($theme->name)
        ->and($html)->toContain('erna-dimas');
});

it('tidak menampilkan baris kosong untuk data yang tidak diisi', function () {
    // Tema boleh tidak dipilih — pelanggan yang belum tahu mau tema apa
    // tetap bisa memesan. Barisnya tidak boleh muncul kosong.
    pesan()->assertRedirect();

    $html = (new AdminOrderNotification(Order::firstOrFail(), 'new_order'))->render();

    expect(Order::firstOrFail()->theme_id)->toBeNull()
        ->and($html)->not->toContain('Tema');
});

it('menjaga baris baru di badan surat', function () {
    /*
     * Isian formulir dan daftar catatan revisi sama-sama beberapa baris.
     * Tanpa pre-line keduanya menyatu jadi satu paragraf panjang.
     */
    pesan(['notes' => 'Baris satu'])->assertRedirect();

    $html = (new AdminOrderNotification(Order::firstOrFail(), 'new_order', [], "Baris satu\nBaris dua"))->render();

    expect($html)->toContain('white-space:pre-line');
});

it('tidak menyuruh admin melacak pesanannya sendiri', function () {
    // Baris pelacakan ditujukan ke pelanggan; admin punya dashboard.
    pesan()->assertRedirect();

    $html = (new AdminOrderNotification(Order::firstOrFail(), 'new_order'))->render();

    expect($html)->not->toContain('Lacak pesanan Anda')
        ->and($html)->toContain('Buka pesanan di dashboard');
});
