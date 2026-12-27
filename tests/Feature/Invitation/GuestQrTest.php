<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use App\Services\Guest\GuestQr;
use App\Services\Invitation\SectionRegistry;
use App\Services\Theme\SectionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->invitation = Invitation::where('slug', 'sage-arch')->firstOrFail();
});

/** Pasang section QR dan nyalakan fitur paketnya. */
function siapkanQr(Invitation $invitation, array $options = [], bool $fitur = true): Guest
{
    $version = $invitation->themeVersion;
    $config = $version->config;
    $config['sections'][] = [
        'key' => 'qr_guest',
        'variant' => 'qr-card',
        'options' => $options,
    ];
    $version->forceFill(['config' => $config])->save();

    /*
     * Undangan demo tema tidak punya pesanan sama sekali — ia milik
     * platform, bukan customer. QR check-in adalah fitur paket, jadi
     * tamunya harus digantung ke satu pesanan dulu.
     */
    $order = Order::factory()->create([
        'invitation_id' => $invitation->id,
        'package_id' => Package::factory()->create([
            'features' => ['qr_checkin' => $fitur],
        ])->id,
    ]);
    $invitation->forceFill(['order_id' => $order->id])->save();

    app(SectionRegistry::class)->flush();

    return Guest::factory()->for($invitation)->create(['name' => 'Ahmad Shofi', 'quota' => 2]);
}

// --------------------------------------------------------------- payload

it('menyandikan token tamu dengan penanda skema', function (): void {
    $guest = Guest::factory()->for($this->invitation)->create();

    expect(app(GuestQr::class)->payload($guest))->toBe('UK1:'.$guest->token);
});

it('membaca kembali token dari hasil pindai', function (): void {
    $guest = Guest::factory()->for($this->invitation)->create();
    $qr = app(GuestQr::class);

    expect($qr->tokenFrom($qr->payload($guest)))->toBe($guest->token);
});

it('membedakan QR asing dari tamu yang tidak ditemukan', function (): void {
    /*
     * Petugas memindai dalam keadaan terburu-buru; tanpa penanda,
     * barcode sekaleng teh hanya bisa dijawab "tamu tidak ditemukan".
     */
    $qr = app(GuestQr::class);

    expect($qr->tokenFrom('8991234567890'))->toBeNull()
        ->and($qr->tokenFrom('https://contoh.test/apa-saja'))->toBeNull()
        ->and($qr->tokenFrom(''))->toBeNull();
});

it('menolak token yang bentuknya tidak mungkin', function (): void {
    $qr = app(GuestQr::class);

    expect($qr->tokenFrom('UK1:pendek'))->toBeNull()
        ->and($qr->tokenFrom('UK1:kepanjangansekali'))->toBeNull()
        ->and($qr->tokenFrom('UK1:ada spasi'))->toBeNull();
});

it('memaafkan spasi di sekitar hasil pindai', function (): void {
    $guest = Guest::factory()->for($this->invitation)->create();
    $qr = app(GuestQr::class);

    expect($qr->tokenFrom("  {$qr->payload($guest)}\n"))->toBe($guest->token);
});

// ------------------------------------------------------------------- svg

it('menghasilkan SVG tanpa prolog XML', function (): void {
    $guest = Guest::factory()->for($this->invitation)->create();

    $svg = app(GuestQr::class)->svg($guest);

    // Prolog XML tidak sah di tengah dokumen HTML.
    expect($svg)->toStartWith('<svg')->toContain('</svg>');
});

// --------------------------------------------------------------- section

it('menampilkan kartu QR untuk tamu terdaftar', function (): void {
    $guest = siapkanQr($this->invitation);

    $this->get("/sage-arch?to={$guest->token}")
        ->assertOk()
        ->assertSee('QR Check-in')
        ->assertSee('Ahmad Shofi')
        ->assertSee('uk-qr__code', escape: false);
});

it('menyebut kuota ketika tamu membawa lebih dari satu orang', function (): void {
    $guest = siapkanQr($this->invitation);

    $this->get("/sage-arch?to={$guest->token}")
        ->assertSee('Berlaku untuk 2 orang');
});

it('tidak menampilkan kuota untuk tamu satu orang', function (): void {
    $guest = siapkanQr($this->invitation);
    $guest->forceFill(['quota' => 1])->save();

    $this->get("/sage-arch?to={$guest->token}")
        ->assertDontSee('Berlaku untuk');
});

it('tidak menampilkan QR untuk tamu nama mentah', function (): void {
    siapkanQr($this->invitation);

    // Nama mentah tidak punya token, jadi tidak ada yang bisa dipindai.
    $this->get('/sage-arch?to=Budi%20Santoso')
        ->assertOk()
        ->assertDontSee('QR Check-in');
});

it('tidak menampilkan QR ketika paket tidak memuat fitur check-in', function (): void {
    $guest = siapkanQr($this->invitation, fitur: false);

    $this->get("/sage-arch?to={$guest->token}")
        ->assertOk()
        ->assertDontSee('QR Check-in');
});

it('menyembunyikan petunjuk bila opsinya dimatikan', function (): void {
    $guest = siapkanQr($this->invitation, ['show_instruction' => false]);

    $this->get("/sage-arch?to={$guest->token}")
        ->assertSee('QR Check-in')
        ->assertDontSee('Tunjukkan QR ini kepada petugas');
});

it('menampilkan petunjuk secara bawaan', function (): void {
    $guest = siapkanQr($this->invitation);

    $this->get("/sage-arch?to={$guest->token}")
        ->assertSee('Tunjukkan QR ini kepada petugas');
});

it('tidak memuat token tamu lain di halaman yang sama', function (): void {
    $guest = siapkanQr($this->invitation);
    $lain = Guest::factory()->for($this->invitation)->create();

    $this->get("/sage-arch?to={$guest->token}")
        ->assertDontSee($lain->token);
});

// --------------------------------------------------------- admin & builder

it('menyebut section QR sebagai khusus tamu, bukan data yang kurang', function (): void {
    siapkanQr($this->invitation);

    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $dilewati = collect(
        $this->actingAs($admin)
            ->get(route('admin.invitations.edit', $this->invitation))
            ->inertiaProps()['skipped'] ?? [],
    )->firstWhere('key', 'qr_guest');

    /*
     * Pratinjau tidak dibuka tamu mana pun, jadi section ini memang tidak
     * tampil — tapi itu bukan cacat data, dan peringatannya tidak boleh
     * menyuruh admin memperbaiki sesuatu yang sudah benar.
     */
    expect($dilewati)->not->toBeNull()
        ->and($dilewati['reason'])->toBe('needs_guest')
        ->and($dilewati['message'])->toContain('hanya tampil untuk tamu terdaftar');
});

it('menampilkan kartu QR di pratinjau builder tema', function (): void {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $version = $this->invitation->themeVersion;

    /*
     * Admin yang baru memasang kartu QR harus melihatnya. Pratinjau yang
     * memakai nama mentah akan melewatkannya, dan admin menyimpulkan
     * temanya rusak.
     */
    $this->actingAs($admin)
        ->post(route('admin.themes.preview', [$version->theme, $version->version]), [
            'sections' => [
                ['key' => 'qr_guest', 'variant' => 'qr-card', 'enabled' => true, 'options' => []],
            ],
        ])
        ->assertOk()
        ->assertSee('QR Check-in')
        ->assertSee('uk-qr__code', escape: false);
});

it('menyebut section QR dengan nama yang dibaca admin', function (): void {
    // Kunci section adalah istilah teknis; yang muncul di builder tidak
    // boleh ikut teknis.
    expect(app(SectionCatalog::class)->label('qr_guest'))
        ->toBe('QR Check-in');
});
