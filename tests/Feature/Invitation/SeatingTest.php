<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\User;
use App\Services\Invitation\RenderContextFactory;
use App\Services\Invitation\SectionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->invitation = Invitation::where('slug', 'sage-arch')->firstOrFail();
});

/** Pasang section nomor meja dan kembalikan satu tamu yang punya meja. */
function siapkanMeja(Invitation $invitation, array $options = [], ?string $meja = 'A-12'): Guest
{
    $version = $invitation->themeVersion;
    $config = $version->config;
    $config['sections'][] = ['key' => 'seating', 'variant' => 'seating-badge', 'options' => $options];
    $version->forceFill(['config' => $config])->save();

    app(SectionRegistry::class)->flush();

    return Guest::factory()->for($invitation)->create([
        'name' => 'Ahmad Shofi',
        'table_number' => $meja,
        'quota' => 2,
    ]);
}

it('menampilkan nomor meja kepada tamu yang punya meja', function (): void {
    $tamu = siapkanMeja($this->invitation);

    $this->get("/sage-arch?to={$tamu->token}")
        ->assertOk()
        ->assertSee('Nomor Meja')
        ->assertSee('A-12')
        ->assertSee('Ahmad Shofi');
});

it('menyebut berapa orang yang disediakan', function (): void {
    $tamu = siapkanMeja($this->invitation);

    $this->get("/sage-arch?to={$tamu->token}")
        ->assertSee('Disediakan untuk 2 orang');
});

it('tidak menyebut jumlah orang untuk tamu satu orang', function (): void {
    $tamu = siapkanMeja($this->invitation);
    $tamu->forceFill(['quota' => 1])->save();

    $this->get("/sage-arch?to={$tamu->token}")
        ->assertDontSee('Disediakan untuk');
});

it('tidak menampilkan badge untuk tamu yang belum diberi meja', function (): void {
    siapkanMeja($this->invitation, meja: null);
    $tanpaMeja = Guest::factory()->for($this->invitation)->create(['table_number' => null]);

    /*
     * Badge kosong lebih buruk daripada tidak ada badge: tamu akan
     * mengira nomornya belum dimuat dan menunggu.
     */
    $this->get("/sage-arch?to={$tanpaMeja->token}")
        ->assertOk()
        ->assertDontSee('Nomor Meja');
});

it('tidak menampilkan badge untuk tamu nama mentah', function (): void {
    siapkanMeja($this->invitation);

    // Nama mentah tidak terdaftar, jadi tidak ada meja yang dipesan.
    $this->get('/sage-arch?to=Budi%20Santoso')
        ->assertOk()
        ->assertDontSee('Nomor Meja');
});

it('memakai judul badge yang ditentukan tema', function (): void {
    $tamu = siapkanMeja($this->invitation, ['label' => 'Meja Anda']);

    $this->get("/sage-arch?to={$tamu->token}")
        ->assertSee('Meja Anda')
        ->assertSee('A-12');
});

it('menerima nomor meja berupa huruf', function (): void {
    // Nomor meja sering bukan angka: "VIP-2", "Pelaminan", "Teras B".
    $tamu = siapkanMeja($this->invitation, meja: 'Teras B');

    $this->get("/sage-arch?to={$tamu->token}")->assertSee('Teras B');
});

it('tidak memuat nomor meja tamu lain di halaman yang sama', function (): void {
    $tamu = siapkanMeja($this->invitation);
    Guest::factory()->for($this->invitation)->create(['table_number' => 'Z-99']);

    $this->get("/sage-arch?to={$tamu->token}")->assertDontSee('Z-99');
});

it('menyebut section meja sebagai khusus tamu, bukan data yang kurang', function (): void {
    siapkanMeja($this->invitation);

    $dilewati = collect(
        app(RenderContextFactory::class)->make($this->invitation, null, preview: true)->skipped,
    )->first(fn ($s) => $s->key === 'seating');

    /*
     * Pratinjau tidak dibuka tamu mana pun, jadi section ini memang tidak
     * tampil — tapi itu bukan cacat data undangan.
     */
    expect($dilewati)->not->toBeNull()
        ->and($dilewati->reason)->toBe('needs_guest');
});

it('menampilkan badge di pratinjau builder tema', function (): void {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $version = $this->invitation->themeVersion;

    /*
     * Tamu contoh pratinjau punya nomor meja (lihat ThemePreviewController),
     * jadi admin yang baru memasang badge ini bisa melihat hasilnya.
     */
    $this->actingAs($admin)
        ->post(route('admin.themes.preview', [$version->theme, $version->version]), [
            'sections' => [
                ['key' => 'seating', 'variant' => 'seating-badge', 'enabled' => true, 'options' => []],
            ],
        ])
        ->assertOk()
        ->assertSee('Nomor Meja')
        ->assertSee('uk-seating__number', escape: false);
});
