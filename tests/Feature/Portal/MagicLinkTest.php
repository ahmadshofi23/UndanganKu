<?php

declare(strict_types=1);

use App\Enums\MagicLinkType;
use App\Models\Invitation;
use App\Models\InvitationLink;
use App\Models\Order;
use App\Models\User;
use App\Services\Invitation\IssueMagicLink;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('membedakan tautan asing, dicabut, dan kedaluwarsa', function (string $keadaan, int $status) {
    $invitation = Invitation::factory()->create();

    $token = match ($keadaan) {
        'asing' => str_repeat('z', 43),
        'dicabut' => InvitationLink::factory()->for($invitation)->create([
            'type' => MagicLinkType::DataIntake,
            'expires_at' => now()->addDays(10),
            'revoked_at' => now(),
        ])->token,
        'kedaluwarsa' => InvitationLink::factory()->for($invitation)->create([
            'type' => MagicLinkType::DataIntake,
            'expires_at' => now()->subDay(),
        ])->token,
    };

    // Artinya berbeda bagi customer, jadi kodenya tidak boleh disamakan.
    $this->get("/isi/{$token}")->assertStatus($status);
})->with([
    ['asing', 404],
    ['dicabut', 403],
    ['kedaluwarsa', 410],
]);

it('menolak token milik jenis tautan yang lain', function () {
    $invitation = Invitation::factory()->create();

    $review = InvitationLink::factory()->for($invitation)->create([
        'type' => MagicLinkType::Review,
        'expires_at' => now()->addDays(10),
    ]);

    // Tautan review tidak boleh membuka portal pengisian data.
    $this->get("/isi/{$review->token}")->assertNotFound();
});

it('mencabut tautan lama saat menerbitkan yang baru', function () {
    $invitation = Invitation::factory()->create();
    $issuer = app(IssueMagicLink::class);

    $lama = $issuer->handle($invitation, MagicLinkType::DataIntake);
    $baru = $issuer->handle($invitation, MagicLinkType::DataIntake);

    // Kalau customer sempat meneruskan tautan lamanya, menerbitkan yang baru
    // harus mematikan yang lama, bukan menambah pintu masuk kedua.
    expect($lama->fresh()->isRevoked())->toBeTrue()
        ->and($baru->isUsable())->toBeTrue()
        ->and($invitation->links()->usable()->count())->toBe(1);
});

it('tidak menyentuh tautan jenis lain saat menerbitkan ulang', function () {
    $invitation = Invitation::factory()->create();
    $issuer = app(IssueMagicLink::class);

    $review = $issuer->handle($invitation, MagicLinkType::Review);
    $issuer->handle($invitation, MagicLinkType::DataIntake);

    expect($review->fresh()->isRevoked())->toBeFalse();
});

it('memakai masa berlaku berbeda untuk tiap jenis', function () {
    $invitation = Invitation::factory()->create();
    $issuer = app(IssueMagicLink::class);

    $intake = $issuer->handle($invitation, MagicLinkType::DataIntake);
    $review = $issuer->handle($invitation, MagicLinkType::Review);

    // Dibandingkan per tanggal: selisih detik saat pembuatan membuat
    // diffInDays terpotong jadi 29.
    expect($intake->expires_at->toDateString())->toBe(now()->addDays(30)->toDateString())
        ->and($review->expires_at->toDateString())->toBe(now()->addDays(14)->toDateString());
});

it('memakai ulang tautan yang masih hidup', function () {
    $invitation = Invitation::factory()->create();
    $issuer = app(IssueMagicLink::class);

    $pertama = $issuer->current($invitation, MagicLinkType::DataIntake);
    $kedua = $issuer->current($invitation, MagicLinkType::DataIntake);

    expect($kedua->id)->toBe($pertama->id);
});

it('menghitung pembukaan hanya untuk kunjungan halaman', function () {
    $invitation = Invitation::factory()->create();
    $link = app(IssueMagicLink::class)->handle($invitation, MagicLinkType::DataIntake);

    $this->get("/isi/{$link->token}");
    $this->get("/isi/{$link->token}");

    expect($link->fresh()->open_count)->toBe(2)
        ->and($link->fresh()->used_at)->not->toBeNull();
});

it('membuat tautan dari dashboard dan mencabut yang lama', function () {
    $invitation = Invitation::factory()->create();
    $order = Order::factory()->create(['invitation_id' => $invitation->id]);
    $lama = app(IssueMagicLink::class)->handle($invitation, MagicLinkType::DataIntake);

    $this->actingAs(User::factory()->create())
        ->post(route('admin.orders.links.store', $order), ['type' => 'data_intake'])
        ->assertRedirect();

    expect($lama->fresh()->isRevoked())->toBeTrue()
        ->and($invitation->links()->usable()->count())->toBe(1);
});

it('mencabut tautan dari dashboard', function () {
    $invitation = Invitation::factory()->create();
    $order = Order::factory()->create(['invitation_id' => $invitation->id]);
    $link = app(IssueMagicLink::class)->handle($invitation, MagicLinkType::DataIntake);

    $this->actingAs(User::factory()->create())
        ->delete(route('admin.orders.links.destroy', [$order, $link]))
        ->assertRedirect();

    expect($link->fresh()->isRevoked())->toBeTrue();
    $this->get("/isi/{$link->token}")->assertForbidden();
});

it('menolak tautan milik pesanan lain', function () {
    $order = Order::factory()->create(['invitation_id' => Invitation::factory()->create()->id]);
    $lain = Invitation::factory()->create();
    $link = app(IssueMagicLink::class)->handle($lain, MagicLinkType::DataIntake);

    $this->actingAs(User::factory()->create())
        ->delete(route('admin.orders.links.destroy', [$order, $link]))
        ->assertNotFound();

    expect($link->fresh()->isRevoked())->toBeFalse();
});

it('tidak mengindeks halaman status portal', function () {
    $invitation = Invitation::factory()->create();
    $link = InvitationLink::factory()->for($invitation)->create([
        'type' => MagicLinkType::DataIntake,
        'expires_at' => now()->subDay(),
    ]);

    $this->get("/isi/{$link->token}")
        ->assertStatus(410)
        ->assertSee('noindex', escape: false);
});
