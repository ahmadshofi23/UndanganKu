<?php

declare(strict_types=1);

use App\Enums\GiftType;
use App\Models\Invitation;
use App\Models\InvitationGift;
use App\Models\Rsvp;
use App\Services\Invitation\RenderContextFactory;
use App\Services\Invitation\SectionOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->undangan = Invitation::where('slug', 'sage-arch')->firstOrFail();
});

/** Setel satu opsi section pada theme_overrides undangan. */
function setelOpsi(string $sectionKey, array $options): void
{
    $inv = test()->undangan;
    $config = $inv->resolvedConfig();

    foreach ($config['sections'] as $i => $definition) {
        if (($definition['key'] ?? null) === $sectionKey) {
            $config['sections'][$i]['options'] = array_replace(
                $definition['options'] ?? [],
                $options,
            );
        }
    }

    $inv->forceFill(['theme_overrides' => $config])->save();
    test()->undangan = $inv->fresh();
}

function ucapanBanyak(int $jumlah): void
{
    Rsvp::factory()->count($jumlah)->for(test()->undangan)->create([
        'message' => 'Selamat berbahagia',
        'is_approved' => true,
    ]);
}

// ------------------------------------------------------- wishes.per_page

it('memakai sepuluh bila temanya tidak menyebut apa pun', function () {
    expect(app(SectionOptions::class)->wishesPerPage($this->undangan))->toBe(10);
});

it('mengikuti per_page dari tema', function () {
    setelOpsi('wishes', ['per_page' => 25]);

    expect(app(SectionOptions::class)->wishesPerPage($this->undangan))->toBe(25);
});

it('menjepit per_page yang di luar batas', function () {
    /*
     * Nilainya datang dari jsonb yang bisa disunting tangan atau
     * tertinggal dari versi tema lama; tanpa jepitan, satu angka nyasar
     * membuat endpoint mengirim seluruh ucapan sekaligus.
     */
    setelOpsi('wishes', ['per_page' => 9999]);
    expect(app(SectionOptions::class)->wishesPerPage($this->undangan))->toBe(50);

    setelOpsi('wishes', ['per_page' => 1]);
    expect(app(SectionOptions::class)->wishesPerPage($this->undangan))->toBe(5);
});

it('mengabaikan per_page yang bukan angka', function () {
    setelOpsi('wishes', ['per_page' => 'banyak']);

    expect(app(SectionOptions::class)->wishesPerPage($this->undangan))->toBe(10);
});

it('membatasi endpoint ucapan sesuai per_page', function () {
    Rsvp::where('invitation_id', $this->undangan->id)->delete();
    ucapanBanyak(30);
    setelOpsi('wishes', ['per_page' => 25]);

    $data = $this->getJson(route('invitation.wishes', ['slug' => $this->undangan->slug]))
        ->assertOk()->json();

    expect($data['data'])->toHaveCount(25)
        ->and($data['meta']['has_more'])->toBeTrue();
});

it('menyamakan halaman pertama yang dirender server dengan endpointnya', function () {
    /*
     * Dulu halaman pertama dipatok 10 di RenderContextFactory sementara
     * endpointnya memakai per_page: tema yang menyetel 25 menampilkan 10
     * lalu melompat ke 25 saat "muat lagi".
     */
    Rsvp::where('invitation_id', $this->undangan->id)->delete();
    ucapanBanyak(30);
    setelOpsi('wishes', ['per_page' => 25]);

    $ctx = app(RenderContextFactory::class)->make($this->undangan, null);

    expect($ctx->wishes)->toHaveCount(25);
});

// ----------------------------------------------------- gift.show_address

it('menyertakan hadiah alamat secara baku', function () {
    $data = $this->getJson(route('invitation.gifts', ['slug' => $this->undangan->slug]))
        ->assertOk()->json('data');

    expect(collect($data)->pluck('type'))->toContain('address');
});

it('membuang hadiah alamat saat opsinya dimatikan', function () {
    /*
     * Yang dibuang hadiahnya, bukan hanya kolom alamatnya: field address
     * hanya terisi pada hadiah bertipe address, jadi mengosongkannya
     * menyisakan kartu "Alamat" tanpa isi.
     */
    setelOpsi('gift', ['show_address' => false]);

    $data = $this->getJson(route('invitation.gifts', ['slug' => $this->undangan->slug]))
        ->assertOk()->json('data');

    expect(collect($data)->pluck('type'))->not->toContain('address')
        // Rekening bank tetap ada; yang dimatikan hanya alamatnya.
        ->and(collect($data)->pluck('type'))->toContain('bank');
});

it('tidak pernah mengirim alamat ke klien saat opsinya mati', function () {
    // Disaring di server: menyembunyikannya di sisi klien berarti alamat
    // rumah pengantin tetap terkirim ke siapa pun yang membuka endpoint.
    setelOpsi('gift', ['show_address' => false]);

    $this->getJson(route('invitation.gifts', ['slug' => $this->undangan->slug]))
        ->assertOk()
        ->assertDontSee('Jl. Merdeka');
});

it('tetap menyajikan hadiah lain saat hanya alamat yang dimatikan', function () {
    InvitationGift::where('invitation_id', $this->undangan->id)
        ->where('type', GiftType::Address)->delete();
    setelOpsi('gift', ['show_address' => false]);

    $this->getJson(route('invitation.gifts', ['slug' => $this->undangan->slug]))->assertOk();
});
