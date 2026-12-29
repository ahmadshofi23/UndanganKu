<?php

declare(strict_types=1);

use App\Enums\MagicLinkType;
use App\Enums\OrderStatus;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Services\Invitation\IssueMagicLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * Portal milik pesanan dengan paket yang fiturnya ditentukan di sini.
 *
 * Dua kolom menghubungkan pesanan dan undangan — orders.invitation_id
 * dibaca papan kanban, invitations.order_id dibaca mesin render. Dua
 * duanya diisi, persis seperti yang dilakukan pembuatan undangan dari
 * pesanan; mengisi satu saja membuat gerbang paket diam tanpa gagal.
 *
 * @return array{Invitation, Order, string}
 */
function portalBerpaket(bool $musik): array
{
    $invitation = Invitation::factory()->create();
    $order = Order::factory()->create([
        'invitation_id' => $invitation->id,
        'status' => OrderStatus::WaitingData,
        'package_id' => Package::factory()->create([
            'features' => ['custom_music' => $musik],
        ])->id,
    ]);
    $invitation->forceFill(['order_id' => $order->id])->save();

    $link = app(IssueMagicLink::class)->handle($invitation, MagicLinkType::DataIntake);

    return [$invitation->fresh(), $order, $link->token];
}

it('menyembunyikan langkah musik dari paket yang tidak membelinya', function (): void {
    [, , $token] = portalBerpaket(musik: false);

    $this->get("/isi/{$token}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Portal/Intake')
            ->has('steps', 7)
            ->where('steps', fn ($steps) => collect($steps)->pluck('key')->doesntContain('music')));
});

it('menampilkan langkah musik untuk paket yang membelinya', function (): void {
    [, , $token] = portalBerpaket(musik: true);

    $this->get("/isi/{$token}")
        ->assertInertia(fn ($page) => $page
            ->has('steps', 8)
            ->where('steps', fn ($steps) => collect($steps)->pluck('key')->contains('music')));
});

/*
 * Layarnya memang tidak menampilkan langkah ini, tapi yang menolak harus
 * server: tab lama yang dibuka sebelum paketnya turun masih memegang
 * formulirnya.
 */
it('menolak simpanan langkah musik yang dikirim langsung', function (): void {
    [$invitation, , $token] = portalBerpaket(musik: false);

    $this->patchJson("/isi/{$token}", [
        'step' => 'music',
        'payload' => ['music_autoplay' => true],
    ])->assertSessionHas('error');

    expect($invitation->fresh()->settings['music_autoplay'] ?? null)->toBeNull();
});

it('menerima simpanan langkah musik untuk paket yang membelinya', function (): void {
    [, , $token] = portalBerpaket(musik: true);

    $this->patchJson("/isi/{$token}", [
        'step' => 'music',
        'payload' => ['music_autoplay' => true],
    ])->assertSessionMissing('error');
});

/*
 * Lagu tidak pernah masuk lewat portal: endpoint medianya hanya menerima
 * cover, gallery, dan qris. Diuji supaya kalau suatu saat koleksi musik
 * ditambahkan ke daftar itu, gerbang paketnya ikut dipikirkan — bukan
 * ditemukan setelah pelanggan Basic mengunggah lagu yang tak berbunyi.
 */
it('tidak menerima koleksi musik di endpoint media portal', function (): void {
    Storage::fake('public');
    [$invitation, , $token] = portalBerpaket(musik: true);

    $this->post("/isi/{$token}/media", [
        'collection' => 'music',
        'files' => [UploadedFile::fake()->create('lagu.mp3', 500, 'audio/mpeg')],
    ])->assertSessionHasErrors('collection');

    expect($invitation->media()->count())->toBe(0);
});

/*
 * Penyebut kemajuan ikut langkah yang ditanyakan. "8/8" di layar yang
 * hanya punya tujuh langkah tidak akan pernah tercapai, dan yang
 * membacanya mengira ada yang terlewat.
 */
it('menghitung kemajuan dari langkah yang ditanyakan saja', function (): void {
    [, , $token] = portalBerpaket(musik: false);

    $this->patchJson("/isi/{$token}", ['step' => 'settings', 'payload' => []]);

    $this->get("/isi/{$token}")
        ->assertInertia(fn ($page) => $page->has('steps', 7));
});
