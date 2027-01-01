<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\CheckinPinController;
use App\Http\Controllers\Admin\CustomerEmailController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GuestController;
use App\Http\Controllers\Admin\GuestImportController;
use App\Http\Controllers\Admin\GuestMessageController;
use App\Http\Controllers\Admin\InvitationCreateController;
use App\Http\Controllers\Admin\InvitationDataController;
use App\Http\Controllers\Admin\InvitationDomainController;
use App\Http\Controllers\Admin\InvitationEditorController;
use App\Http\Controllers\Admin\InvitationExtensionController;
use App\Http\Controllers\Admin\InvitationMediaController;
use App\Http\Controllers\Admin\InvitationPreviewController;
use App\Http\Controllers\Admin\InvitationSettingsController;
use App\Http\Controllers\Admin\InvitationStatusController;
use App\Http\Controllers\Admin\MagicLinkController;
use App\Http\Controllers\Admin\OrderBoardController;
use App\Http\Controllers\Admin\OrderDetailController;
use App\Http\Controllers\Admin\OrderNotesController;
use App\Http\Controllers\Admin\OrderStatusController;
use App\Http\Controllers\Admin\PackageListController;
use App\Http\Controllers\Admin\PackageSettingsController;
use App\Http\Controllers\Admin\PaymentRecordController;
use App\Http\Controllers\Admin\ThemeBuilderController;
use App\Http\Controllers\Admin\ThemeController;
use App\Http\Controllers\Admin\ThemeListController;
use App\Http\Controllers\Admin\ThemePreviewController;
use App\Http\Controllers\Admin\ThemePublishController;
use App\Http\Controllers\Admin\ThemeVersionController;
use App\Http\Controllers\Admin\WishBookController;
use App\Http\Controllers\Api\SlugCheckController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Checkin\ScannerController;
use App\Http\Controllers\Checkin\ScannerWorkerController;
use App\Http\Controllers\Infra\CaddyAskController;
use App\Http\Controllers\Invitation\CalendarController;
use App\Http\Controllers\Invitation\GiftsController;
use App\Http\Controllers\Invitation\ShowDemoController;
use App\Http\Controllers\Invitation\ShowInvitationController;
use App\Http\Controllers\Invitation\StoreRsvpController;
use App\Http\Controllers\Invitation\WishesController;
use App\Http\Controllers\Portal\IntakeController;
use App\Http\Controllers\Portal\IntakeGuestController;
use App\Http\Controllers\Portal\IntakeMediaController;
use App\Http\Controllers\Portal\ReviewController;
use App\Http\Controllers\Public\OrderFormController;
use App\Http\Controllers\Public\PackageController;
use App\Http\Controllers\Public\RootController;
use App\Http\Controllers\Public\StoreOrderController;
use App\Http\Controllers\Public\ThemeCatalogController;
use App\Http\Controllers\Public\ThemeDetailController;
use App\Http\Controllers\Public\TrackOrderController;
use App\Http\Controllers\Public\WishBookDownloadController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Etalase
|--------------------------------------------------------------------------
*/

/*
 * Etalase publik (Inertia). Harus berada di ATAS route undangan `/{slug}`,
 * karena slug catch-all itu akan menelan path apa pun yang tidak cocok
 * lebih dulu. Semua path di sini juga ada di `reserved_slugs`, jadi tidak
 * ada undangan yang bisa memakainya.
 */
/*
 * Dua arti: etalase di host aplikasi, undangan di domain kustom
 * terverifikasi (dokumen 16 §4.8).
 */
Route::get('/', RootController::class)->name('home');
Route::get('/tema', ThemeCatalogController::class)->name('themes.index');
Route::get('/tema/{theme:slug}', ThemeDetailController::class)->name('themes.show');
Route::get('/paket', PackageController::class)->name('packages.index');

Route::get('/pesan', OrderFormController::class)->name('order.create');
Route::post('/pesan', StoreOrderController::class)
    ->middleware('throttle:order')
    ->name('order.store');

/*
 * Ditanya Caddy sebelum menerbitkan sertifikat TLS untuk sebuah host.
 * Hanya dapat dijangkau dari server itu sendiri (Caddy memanggil
 * 127.0.0.1); dipasang throttle karena jalur ini menyentuh cache dan
 * basis data untuk host yang belum dikenal.
 */
Route::get('/caddy/ask', CaddyAskController::class)
    ->middleware('throttle:60,1')
    ->name('caddy.ask');

Route::get('/cek-pesanan', [TrackOrderController::class, 'show'])->name('order.track');
Route::post('/cek-pesanan', [TrackOrderController::class, 'lookup'])
    ->middleware('throttle:20,1')
    ->name('order.track.lookup');

/*
 * Buku ucapan PDF (dokumen 16 §4.6). Tautannya bertanda tangan dan
 * berumur pendek, dibuat saat customer lolos di /cek-pesanan.
 */
Route::get('/cek-pesanan/{order}/buku-ucapan', WishBookDownloadController::class)
    ->middleware(['signed', 'throttle:10,1'])
    ->name('order.track.wish-book');

/*
 * Pemindai check-in petugas penerima tamu (dokumen 04 §6).
 *
 * Di luar grup admin: yang memakainya adalah petugas yang dipinjami ponsel
 * di pintu masuk, bukan pemegang akun. Penjaganya kode acara + PIN.
 */
/*
 * Di akar, bukan di bawah /scan/{order}: cakupan service worker dibatasi
 * oleh letak berkasnya, dan berkas di dalam /scan/UK-XXXXX/ hanya akan
 * mencakup satu acara.
 */
Route::get('/scan-sw.js', ScannerWorkerController::class)->name('scan.worker');

Route::prefix('scan/{order}')->name('scan.')->group(function () {
    Route::get('/', [ScannerController::class, 'show'])->name('show');
    Route::post('masuk', [ScannerController::class, 'auth'])
        ->middleware('throttle:scan-auth')
        ->name('auth');
    Route::post('keluar', [ScannerController::class, 'logout'])->name('logout');
    Route::post('checkin', [ScannerController::class, 'checkin'])
        ->middleware('throttle:scan-checkin')
        ->name('checkin');
    Route::get('rekap', [ScannerController::class, 'recap'])->name('recap');
});

Route::get('/api/slug-check', SlugCheckController::class)
    ->middleware('throttle:30,1')
    ->name('api.slug-check');

/*
|--------------------------------------------------------------------------
| Undangan
|--------------------------------------------------------------------------
| Route slug harus didaftarkan PALING AKHIR karena menangkap segmen tunggal
| apa pun. Daftar slug terlarang ada di config/undanganku.php.
*/

/*
|--------------------------------------------------------------------------
| Endpoint undangan
|--------------------------------------------------------------------------
| Diletakkan di bawah prefix /u/ supaya tidak pernah bentrok dengan slug.
*/

Route::prefix('u/{slug}')
    ->group(function (): void {
        Route::get('kalender/{event}', CalendarController::class)
            ->whereNumber('event')
            ->name('invitation.calendar');

        Route::get('ucapan', WishesController::class)
            ->middleware('throttle:60,1')
            ->name('invitation.wishes');

        Route::get('hadiah', GiftsController::class)
            ->middleware('throttle:30,1')
            ->name('invitation.gifts');

        Route::post('rsvp', StoreRsvpController::class)
            ->middleware('throttle:rsvp')
            ->name('invitation.rsvp');
    })
    ->where('slug', '[A-Za-z0-9][A-Za-z0-9\-]{1,139}');

/*
 * Portal pengisian data. Tanpa akun dan tanpa kata sandi: customer sudah
 * diverifikasi lewat WhatsApp, dan memaksa mereka membuat akun hanya untuk
 * mengisi formulir sekali seumur hidup adalah hambatan tanpa manfaat
 * (dokumen 08 §3, dokumen 12 §1).
 */
Route::middleware('magic:data_intake')->prefix('isi/{token}')->group(function (): void {
    Route::get('/', [IntakeController::class, 'show'])->name('intake.show');

    Route::middleware('throttle:intake-save')
        ->patch('/', [IntakeController::class, 'save'])->name('intake.save');

    Route::middleware('throttle:intake-media')->group(function (): void {
        Route::post('media', [IntakeMediaController::class, 'store'])->name('intake.media.store');
        Route::patch('media/{media}', [IntakeMediaController::class, 'update'])->name('intake.media.update');
        Route::delete('media/{media}', [IntakeMediaController::class, 'destroy'])->name('intake.media.destroy');
    });

    Route::post('tamu', [IntakeGuestController::class, 'store'])->name('intake.guests.import');
    Route::post('kirim', [IntakeController::class, 'submit'])->name('intake.submit');
});

/*
 * Halaman review. Customer melihat undangannya utuh, lalu menyetujui atau
 * menitipkan catatan revisi per bagian.
 */
Route::middleware('magic:review')->prefix('review/{token}')->group(function (): void {
    Route::get('/', [ReviewController::class, 'show'])->name('review.show');
    Route::get('pratinjau', [ReviewController::class, 'preview'])->name('review.preview');
    Route::post('revisi', [ReviewController::class, 'revision'])->name('review.revision');
    Route::post('setujui', [ReviewController::class, 'approve'])->name('review.approve');
});

/*
 * Auth admin. Tidak ada pendaftaran mandiri: akun dibuat lewat seeder atau
 * oleh admin lain (dokumen 09 §12).
 */
Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [LoginController::class, 'show'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store'])->middleware('throttle:10,1');
});

Route::post('/keluar', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/*
 * Dua langkah: halaman pemasangan dan verifikasinya sendiri tidak boleh
 * memakai middleware `2fa`, karena itu akan mengarahkan ke dirinya sendiri
 * tanpa henti.
 */
Route::middleware(['auth', 'active'])
    ->prefix('dua-langkah')
    ->name('two-factor.')
    ->group(function (): void {
        Route::get('pasang', [TwoFactorController::class, 'setup'])->name('setup');
        Route::post('pasang', [TwoFactorController::class, 'confirm'])->name('confirm');
        Route::get('verifikasi', [TwoFactorController::class, 'challenge'])->name('challenge');
        Route::post('verifikasi', [TwoFactorController::class, 'verify'])->name('verify');
        Route::get('kelola', [TwoFactorController::class, 'manage'])->name('manage');
        Route::post('kode-pemulihan', [TwoFactorController::class, 'regenerate'])->name('regenerate');
        Route::delete('/', [TwoFactorController::class, 'destroy'])->name('destroy');
    });

Route::middleware(['auth', 'active', '2fa'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('tema', ThemeListController::class)->name('themes.index');
        Route::post('tema', [ThemeController::class, 'store'])->name('themes.store');
        Route::post('tema/{theme}/duplikat', [ThemeController::class, 'duplicate'])->name('themes.duplicate');
        Route::post('tema/{theme}/pensiun', [ThemeController::class, 'retire'])->name('themes.retire');
        Route::post('tema/{theme}/aktifkan', [ThemeController::class, 'restore'])->name('themes.restore');
        Route::post('tema/{theme}/draf', [ThemeBuilderController::class, 'draft'])->name('themes.draft');
        Route::get('tema/{theme}/versi', [ThemeVersionController::class, 'show'])->name('themes.versions');
        Route::post('tema/{theme}/versi/pindah', [ThemeVersionController::class, 'move'])->name('themes.versions.move');
        Route::get('tema/{theme}/versi/{version}', [ThemeBuilderController::class, 'show'])
            ->whereNumber('version')
            ->name('themes.builder');
        Route::put('tema/{theme}/versi/{version}', [ThemeBuilderController::class, 'update'])
            ->whereNumber('version')
            ->name('themes.builder.update');
        Route::post('tema/{theme}/versi/{version}/pratinjau', ThemePreviewController::class)
            ->whereNumber('version')
            ->name('themes.preview');
        Route::post('tema/{theme}/versi/{version}/periksa', [ThemePublishController::class, 'check'])
            ->whereNumber('version')
            ->name('themes.check');
        Route::post('tema/{theme}/versi/{version}/terbitkan', [ThemePublishController::class, 'store'])
            ->whereNumber('version')
            ->name('themes.publish');

        /*
         * Paket & tier (dokumen 09 §10). Di sinilah tier yang dipilih saat
         * membuat tema mendapat artinya: paket tier X membuka tema tier <= X.
         * Tidak ada route hapus — paket lama dinonaktifkan, karena pesanan
         * menunjuk ke sini.
         */
        Route::get('paket', PackageListController::class)->name('packages.index');
        Route::post('paket', [PackageSettingsController::class, 'store'])->name('packages.store');
        Route::put('paket/{package}', [PackageSettingsController::class, 'update'])->name('packages.update');

        Route::get('pesanan', OrderBoardController::class)->name('orders.index');
        Route::get('pesanan/{order}', OrderDetailController::class)->name('orders.show');
        Route::post('pesanan/{order}/status', OrderStatusController::class)->name('orders.status');
        Route::post('pesanan/{order}/pembayaran', PaymentRecordController::class)->name('orders.payment');

        // Perpanjangan masa aktif, dengan atau tanpa uang (dokumen 16 §4.7)
        Route::post('pesanan/{order}/perpanjang', InvitationExtensionController::class)
            ->name('orders.extend');

        // Domain kustom (dokumen 16 §4.8)
        Route::post('pesanan/{order}/domain', [InvitationDomainController::class, 'store'])
            ->name('orders.domain.store');
        Route::post('pesanan/{order}/domain/verifikasi', [InvitationDomainController::class, 'verify'])
            ->name('orders.domain.verify');
        Route::delete('pesanan/{order}/domain', [InvitationDomainController::class, 'destroy'])
            ->name('orders.domain.destroy');
        Route::patch('pesanan/{order}/catatan', OrderNotesController::class)->name('orders.notes');
        Route::post('pesanan/{order}/email', [CustomerEmailController::class, 'store'])->name('orders.email');
        Route::post('pesanan/{order}/pin', [CheckinPinController::class, 'store'])->name('orders.pin.store');
        Route::delete('pesanan/{order}/pin', [CheckinPinController::class, 'destroy'])->name('orders.pin.destroy');
        /*
         * Jembatan pesanan → undangan. Sebelum ini tidak ada rute mana pun
         * yang membuat Invitation, jadi pesanan sungguhan mentok di
         * "Menunggu data" dan portal pelanggan tidak pernah bisa dibuka.
         */
        Route::post('pesanan/{order}/undangan', [InvitationCreateController::class, 'store'])
            ->name('orders.invitation.store');

        Route::post('pesanan/{order}/tautan', [MagicLinkController::class, 'store'])->name('orders.links.store');
        Route::delete('pesanan/{order}/tautan/{link}', [MagicLinkController::class, 'destroy'])->name('orders.links.destroy');

        Route::prefix('undangan/{invitation}')->group(function (): void {
            Route::get('edit', InvitationEditorController::class)->name('invitations.edit');
            Route::get('pratinjau', InvitationPreviewController::class)->name('invitations.preview');

            Route::patch('data', [InvitationDataController::class, 'update'])->name('invitations.data');
            Route::patch('pengaturan', [InvitationSettingsController::class, 'update'])->name('invitations.settings');
            Route::patch('tampilan', [InvitationSettingsController::class, 'appearance'])->name('invitations.appearance');
            Route::post('status', InvitationStatusController::class)->name('invitations.status');

            Route::post('media', [InvitationMediaController::class, 'store'])->name('invitations.media.store');
            Route::patch('media/{media}', [InvitationMediaController::class, 'update'])->name('invitations.media.update');
            Route::delete('media/{media}', [InvitationMediaController::class, 'destroy'])->name('invitations.media.destroy');
            Route::post('media/urutan', [InvitationMediaController::class, 'reorder'])->name('invitations.media.reorder');

            Route::get('tamu', [GuestController::class, 'index'])->name('guests.index');
            Route::post('tamu', [GuestController::class, 'store'])->name('guests.store');
            Route::patch('tamu/{guest}', [GuestController::class, 'update'])->name('guests.update');
            Route::delete('tamu/{guest}', [GuestController::class, 'destroy'])->name('guests.destroy');
            Route::post('tamu/massal', [GuestController::class, 'bulk'])->name('guests.bulk');

            Route::post('tamu/impor/pratinjau', [GuestImportController::class, 'preview'])->name('guests.import.preview');
            Route::post('tamu/impor', [GuestImportController::class, 'store'])->name('guests.import');

            Route::get('tamu/pesan', [GuestMessageController::class, 'index'])->name('guests.message');

            // Rekap kehadiran hari H (dokumen 16 §4.4)
            Route::get('kehadiran', [AttendanceController::class, 'index'])->name('attendance.index');
            Route::get('kehadiran/data', [AttendanceController::class, 'data'])->name('attendance.data');
            Route::get('kehadiran/ekspor', [AttendanceController::class, 'exportXlsx'])->name('attendance.export');

            // Buku ucapan PDF (dokumen 16 §4.6)
            Route::get('ucapan/pdf', WishBookController::class)->name('wish-book');
            Route::post('tamu/pesan/template', [GuestMessageController::class, 'saveTemplate'])->name('guests.message.template');
            Route::post('tamu/{guest}/terkirim', [GuestMessageController::class, 'markSent'])->name('guests.mark-sent');
        });
    });

Route::get('/demo/{demoSlug}', ShowDemoController::class)
    ->where('demoSlug', '[A-Za-z0-9\-]+')
    ->name('invitation.demo');

Route::get('/{slug}', ShowInvitationController::class)
    ->where('slug', '[A-Za-z0-9][A-Za-z0-9\-]{1,139}')
    ->name('invitation.show');
