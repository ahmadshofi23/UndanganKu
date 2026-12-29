<?php

declare(strict_types=1);

use App\Models\Invitation;
use App\Models\InvitationDomain;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use App\Services\Dns\DnsLookup;
use App\Services\Dns\FakeDnsLookup;
use App\Services\Invitation\HostNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    config(['app.url' => 'https://undanganku.test']);

    $this->dns = new FakeDnsLookup;
    $this->app->instance(DnsLookup::class, $this->dns);

    $this->admin = User::factory()->admin()->create();
    $this->undangan = Invitation::where('slug', 'sage-arch')->firstOrFail();
    $this->pesanan = Order::factory()->create([
        'package_id' => Package::where('slug', 'exclusive')->firstOrFail()->id,
    ]);
    $this->undangan->forceFill(['order_id' => $this->pesanan->id])->save();
});

function domainUji(string $host = 'ayu-rizky.com', bool $terverifikasi = false): InvitationDomain
{
    return InvitationDomain::factory()
        ->for(test()->undangan)
        ->when($terverifikasi, fn ($f) => $f->verified())
        ->create(['host' => $host]);
}

// ------------------------------------------------------- normalisasi host

it('membersihkan host yang ditempel apa adanya', function (string $masukan, ?string $hasil) {
    expect(HostNormalizer::normalize($masukan))->toBe($hasil);
})->with([
    // Yang ditempel admin jarang berupa nama host bersih.
    ['ayu-rizky.com', 'ayu-rizky.com'],
    ['https://ayu-rizky.com/undangan?to=budi', 'ayu-rizky.com'],
    ['  AYU-Rizky.COM  ', 'ayu-rizky.com'],
    ['ayu-rizky.com.', 'ayu-rizky.com'],
    ['ayu-rizky.com:8443', 'ayu-rizky.com'],
    ['www.ayu-rizky.com', 'www.ayu-rizky.com'],

    // Yang bukan domain.
    ['', null],
    ['tanpatitik', null],
    ['192.168.1.1', null],
    ['-awalanstrip.com', null],
    ['spasi di tengah.com', null],
]);

it('mengubah nama berhuruf non-ASCII jadi punycode', function () {
    // Header Host dari peramban selalu punycode; menyimpan bentuk
    // unicode membuat pencocokannya tidak pernah kena.
    expect(HostNormalizer::normalize('pernikahan-déwi.com'))->toBe('xn--pernikahan-dwi-mkb.com');
});

// ------------------------------------------- host aplikasi tidak bisa diklaim

it('menandai host aplikasi sendiri sebagai terlarang', function () {
    /*
     * Tanpa penjaga ini, pencocokan Host akan membelokkan seluruh situs
     * — etalase dan dashboard admin sekalian — ke satu undangan.
     */
    expect(HostNormalizer::reserved('undanganku.test'))->toBeTrue()
        ->and(HostNormalizer::reserved('admin.undanganku.test'))->toBeTrue()
        ->and(HostNormalizer::reserved('ayu-rizky.com'))->toBeFalse()
        // Bukan subdomain, hanya akhiran yang mirip.
        ->and(HostNormalizer::reserved('bukanundanganku.test'))->toBeFalse();
});

it('menolak admin menyimpan host aplikasi sebagai domain kustom', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.orders.domain.store', $this->pesanan->code), ['host' => 'undanganku.test'])
        ->assertSessionHasErrors('host');

    expect(InvitationDomain::count())->toBe(0);
});

it('menolak subdomain host aplikasi', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.orders.domain.store', $this->pesanan->code), ['host' => 'ADMIN.undanganku.test'])
        ->assertSessionHasErrors('host');
});

// --------------------------------------------------------------- verifikasi

it('memverifikasi lewat record TXT', function () {
    $domain = domainUji();
    $this->dns->set($domain->txtName(), ['v=spf1 -all', $domain->verification_token]);

    $this->actingAs($this->admin)
        ->post(route('admin.orders.domain.verify', $this->pesanan->code))
        ->assertSessionHasNoErrors();

    expect($domain->fresh()->isVerified())->toBeTrue();
});

it('gagal verifikasi kalau recordnya belum ada', function () {
    $domain = domainUji();

    $this->actingAs($this->admin)
        ->post(route('admin.orders.domain.verify', $this->pesanan->code))
        ->assertSessionHasErrors('host');

    expect($domain->fresh()->isVerified())->toBeFalse()
        // Tetap dicatat kapan terakhir dicoba.
        ->and($domain->fresh()->last_checked_at)->not->toBeNull();
});

it('menolak token milik undangan lain', function () {
    $domain = domainUji();
    $this->dns->set($domain->txtName(), 'undanganku-verify=token-orang-lain');

    $this->actingAs($this->admin)
        ->post(route('admin.orders.domain.verify', $this->pesanan->code))
        ->assertSessionHasErrors('host');
});

it('tidak mencabut verifikasi lama saat DNS sesaat tidak menjawab', function () {
    /*
     * Resolver bisa meleset sesaat. Mematikan undangan pelanggan karena
     * satu kueri gagal jauh lebih merugikan daripada membiarkan domain
     * yang recordnya sudah dihapus tetap hidup sampai diperiksa orang.
     */
    $domain = domainUji(terverifikasi: true);
    $waktuLama = $domain->verified_at;

    $this->actingAs($this->admin)->post(route('admin.orders.domain.verify', $this->pesanan->code));

    expect($domain->fresh()->isVerified())->toBeTrue()
        ->and($domain->fresh()->verified_at->toIso8601String())->toBe($waktuLama->toIso8601String());
});

it('memberi token baru setiap host diganti', function () {
    // Token lama sudah pernah ditulis di DNS domain sebelumnya; memakai
    // ulang berarti pemilik lama ikut bisa memverifikasi yang baru.
    $domain = domainUji(terverifikasi: true);
    $tokenLama = $domain->verification_token;

    $this->actingAs($this->admin)
        ->post(route('admin.orders.domain.store', $this->pesanan->code), ['host' => 'ayu-dan-rizky.com'])
        ->assertSessionHasNoErrors();

    $baru = $domain->fresh();

    expect($baru->host)->toBe('ayu-dan-rizky.com')
        ->and($baru->verification_token)->not->toBe($tokenLama)
        ->and($baru->isVerified())->toBeFalse();
});

it('menolak domain yang sudah dipakai undangan lain', function () {
    $lain = Invitation::where('slug', '!=', 'sage-arch')->firstOrFail();
    InvitationDomain::factory()->for($lain)->create(['host' => 'ayu-rizky.com']);

    $this->actingAs($this->admin)
        ->post(route('admin.orders.domain.store', $this->pesanan->code), ['host' => 'ayu-rizky.com'])
        ->assertSessionHasErrors('host');
});

// ------------------------------------------------------------ gerbang paket

it('menolak paket yang tidak memuat domain kustom', function () {
    $this->pesanan->forceFill([
        'package_id' => Package::where('slug', 'basic')->firstOrFail()->id,
    ])->save();

    $this->actingAs($this->admin)
        ->post(route('admin.orders.domain.store', $this->pesanan->code), ['host' => 'ayu-rizky.com'])
        ->assertSessionHasErrors('host');

    expect(InvitationDomain::count())->toBe(0);
});

it('menolak editor mengelola domain', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('admin.orders.domain.store', $this->pesanan->code), ['host' => 'ayu-rizky.com'])
        ->assertForbidden();
});

// --------------------------------------------------------- pencocokan Host

it('menyajikan undangan di akar domain terverifikasi', function () {
    domainUji(terverifikasi: true);

    $this->get('http://ayu-rizky.com/')
        ->assertOk()
        ->assertSee($this->undangan->title);
});

it('tetap menyajikan etalase di host aplikasi', function () {
    domainUji(terverifikasi: true);

    $this->get('http://undanganku.test/')->assertOk()->assertSee('Undangan');
});

it('tidak menyajikan apa pun di domain yang belum terverifikasi', function () {
    domainUji();

    // Tanpa verifikasi, host itu tidak dikenal — jadi akarnya tetap etalase.
    $this->get('http://ayu-rizky.com/')->assertOk()->assertInertia(fn ($page) => $page->component('Public/Home'));
});

it('menutup halaman masuk admin di domain pelanggan', function () {
    /*
     * Yang paling berbahaya kalau dilewatkan: cookie sesi admin tersebar
     * ke host milik orang lain, dan tiap domain pelanggan jadi halaman
     * masuk yang terlihat sah untuk memancing kredensial.
     */
    domainUji(terverifikasi: true);

    $this->get('http://ayu-rizky.com/masuk')->assertNotFound();
});

it('menutup etalase dan katalog di domain pelanggan', function () {
    domainUji(terverifikasi: true);

    $this->get('http://ayu-rizky.com/tema')->assertNotFound();
    $this->get('http://ayu-rizky.com/paket')->assertNotFound();
    $this->get('http://ayu-rizky.com/cek-pesanan')->assertNotFound();
});

it('tidak menyajikan undangan lain lewat domain pelanggan', function () {
    $lain = Invitation::where('slug', '!=', 'sage-arch')->firstOrFail();
    domainUji(terverifikasi: true);

    $this->get('http://ayu-rizky.com/'.$lain->slug)->assertNotFound();
});

it('membiarkan endpoint yang dipakai halaman undangan', function () {
    // Tanpa ini undangan di domain kustom tampil tapi tidak bisa dipakai.
    domainUji(terverifikasi: true);

    $this->get('http://ayu-rizky.com/u/'.$this->undangan->slug.'/ucapan')->assertOk();
});

it('memakai akar domain kustom sebagai alamat kanonik', function () {
    /*
     * /{slug} sengaja ditutup di domain kustom, jadi og:url yang
     * memakainya akan membuat setiap pratinjau yang dibagikan tamu
     * menunjuk halaman mati.
     */
    domainUji(terverifikasi: true);

    $this->get('http://ayu-rizky.com/')
        // Skemanya ikut APP_URL, tidak dipatok https: TLS belum ada.
        ->assertSee('<meta property="og:url" content="https://ayu-rizky.com/">', escape: false);
});

it('memakai domain kustom untuk tautan personal tamu', function () {
    // Kalau yang masuk dicocokkan lewat domain kustom tapi yang keluar
    // tetap host aplikasi, pelanggan membayar alamat yang tak pernah
    // ditautkan siapa pun.
    domainUji(terverifikasi: true);
    $tamu = $this->undangan->guests()->firstOrFail();

    expect($tamu->invitationUrl())->toBe('https://ayu-rizky.com/?to='.$tamu->token);
});

it('kembali ke host aplikasi selama domain belum terverifikasi', function () {
    domainUji();
    $tamu = $this->undangan->guests()->firstOrFail();

    expect($tamu->invitationUrl())->toContain('undanganku.test/sage-arch?to=');
});

it('mencocokkan host tanpa peduli besar-kecil huruf', function () {
    domainUji(terverifikasi: true);

    $this->get('http://AYU-RIZKY.COM/')->assertOk();
});

// ------------------------------------------------------------ panel admin

it('menyembunyikan panel domain untuk paket tanpa fitur itu', function () {
    // Tidak muncul lalu menolak saat disimpan — tidak muncul sama sekali.
    $this->pesanan->forceFill([
        'package_id' => Package::where('slug', 'basic')->firstOrFail()->id,
    ])->save();

    $this->actingAs($this->admin)
        ->get(route('admin.orders.show', $this->pesanan->code))
        ->assertInertia(fn ($page) => $page->where('domain', null));
});

it('menampilkan record TXT yang harus dipasang', function () {
    $domain = domainUji();

    $this->actingAs($this->admin)
        ->get(route('admin.orders.show', $this->pesanan->code))
        ->assertInertia(fn ($page) => $page
            ->where('domain.host', 'ayu-rizky.com')
            ->where('domain.verified', false)
            ->where('domain.txt_name', '_undanganku-verify.ayu-rizky.com')
            ->where('domain.txt_value', $domain->verification_token));
});

it('melepas domain', function () {
    domainUji(terverifikasi: true);

    $this->actingAs($this->admin)
        ->delete(route('admin.orders.domain.destroy', $this->pesanan->code))
        ->assertSessionHasNoErrors();

    expect(InvitationDomain::count())->toBe(0);

    // Dan host itu langsung berhenti melayani, bukan setelah cache habis.
    $this->get('http://ayu-rizky.com/')->assertInertia(fn ($page) => $page->component('Public/Home'));
});

it('menyertakan IP server agar admin bisa meminta A record', function () {
    /*
     * Verifikasi TXT membuktikan kepemilikan tapi tidak membuat domain
     * sampai ke server. Tanpa petunjuk A record, gejalanya menyesatkan:
     * panel bilang "Terverifikasi" sementara domainnya tidak terbuka
     * sama sekali.
     */
    config()->set('undanganku.server_ip', '203.0.113.10');

    domainUji();

    $this->actingAs($this->admin)
        ->get(route('admin.orders.show', $this->pesanan->code))
        ->assertInertia(fn ($page) => $page->where('domain.server_ip', '203.0.113.10'));
});

it('mengirim IP server kosong bila belum disetel', function () {
    // Lebih baik panelnya diam daripada menyuruh orang mengarahkan
    // domainnya ke alamat yang salah.
    config()->set('undanganku.server_ip', '');

    domainUji();

    $this->actingAs($this->admin)
        ->get(route('admin.orders.show', $this->pesanan->code))
        ->assertInertia(fn ($page) => $page->where('domain.server_ip', ''));
});
