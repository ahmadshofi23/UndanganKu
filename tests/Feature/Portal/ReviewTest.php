<?php

declare(strict_types=1);

use App\Enums\MagicLinkType;
use App\Enums\OrderStatus;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use App\Services\Invitation\IssueMagicLink;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** @return array{0: Invitation, 1: Order, 2: string} */
function review(OrderStatus $status = OrderStatus::InReview, int $maxRevisions = 2, int $used = 0): array
{
    $invitation = Invitation::factory()->create();
    $package = Package::factory()->create(['max_revisions' => $maxRevisions]);
    $order = Order::factory()->create([
        'invitation_id' => $invitation->id,
        'package_id' => $package->id,
        'status' => $status,
        'revisions_used' => $used,
    ]);
    $link = app(IssueMagicLink::class)->handle($invitation, MagicLinkType::Review);

    return [$invitation, $order, $link->token];
}

it('menampilkan halaman review dengan sisa jatah', function () {
    [, , $token] = review(maxRevisions: 3, used: 1);

    $this->get("/review/{$token}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Portal/Review')
            ->where('quota.remaining', 2)
            ->where('quota.exhausted', false)
            ->where('decided', false));
});

it('mencatat revisi dan mengembalikan pesanan ke pengerjaan', function () {
    [, $order, $token] = review();

    $this->post("/review/{$token}/revisi", ['items' => [
        ['section' => 'mempelai', 'note' => 'Gelar Dimas kurang S.Kom.'],
        ['section' => 'foto', 'note' => 'Foto ketiga tolong diganti.'],
    ]])->assertRedirect();

    $order->refresh();
    $event = $order->events()->latest('id')->first();

    expect($order->status)->toBe(OrderStatus::InProgress)
        ->and($order->revisions_used)->toBe(1)
        ->and($event->actor_type->value)->toBe('client')
        ->and($event->meta['revisions'])->toHaveCount(2)
        ->and($event->meta['revisions'][0]['label'])->toBe('Nama & data mempelai');
});

it('memakai satu jatah berapa pun jumlah catatannya', function () {
    [, $order, $token] = review();

    $this->post("/review/{$token}/revisi", ['items' => [
        ['section' => 'mempelai', 'note' => 'a'],
        ['section' => 'acara', 'note' => 'b'],
        ['section' => 'foto', 'note' => 'c'],
    ]])->assertRedirect();

    expect($order->refresh()->revisions_used)->toBe(1);
});

it('menolak revisi saat jatah habis dan menyebut angkanya', function () {
    [, $order, $token] = review(maxRevisions: 2, used: 2);

    $response = $this->from("/review/{$token}")
        ->post("/review/{$token}/revisi", ['items' => [
            ['section' => 'mempelai', 'note' => 'Sekali lagi ya.'],
        ]]);

    $response->assertSessionHasErrors('items');

    // Pesan harus menyebut angkanya, bukan sekadar "jatah habis".
    $pesan = session('errors')->first('items');
    expect($pesan)->toContain('2 dari 2')
        ->and($order->refresh()->revisions_used)->toBe(2)
        ->and($order->status)->toBe(OrderStatus::InReview);
});

it('menolak catatan kosong', function () {
    [, , $token] = review();

    $this->post("/review/{$token}/revisi", ['items' => []])
        ->assertSessionHasErrors('items');
});

it('menolak bagian yang tidak dikenal', function () {
    [, , $token] = review();

    $this->post("/review/{$token}/revisi", ['items' => [
        ['section' => 'bagian-karangan', 'note' => 'apa saja'],
    ]])->assertSessionHasErrors('items.0.section');
});

it('menyetujui undangan', function () {
    [, $order, $token] = review();

    $this->post("/review/{$token}/setujui")->assertRedirect();

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::Approved)
        ->and($order->events()->latest('id')->first()->actor_type->value)->toBe('client');
});

it('menolak keputusan ganda', function () {
    [, $order, $token] = review();

    $this->post("/review/{$token}/setujui")->assertRedirect();

    // Customer menekan tombolnya dua kali, atau membuka tab lama.
    $this->post("/review/{$token}/setujui")->assertSessionHasErrors('approve');
    $this->post("/review/{$token}/revisi", ['items' => [
        ['section' => 'foto', 'note' => 'Berubah pikiran.'],
    ]])->assertSessionHasErrors('items');

    expect($order->refresh()->status)->toBe(OrderStatus::Approved)
        ->and($order->revisions_used)->toBe(0);
});

it('menandai halaman sebagai sudah diputuskan', function () {
    [, , $token] = review(OrderStatus::Approved);

    $this->get("/review/{$token}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('decided', true));
});

it('tidak mengindeks pratinjau review', function () {
    [, , $token] = review();

    $this->get("/review/{$token}/pratinjau")
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Cache-Control', 'no-store, private');
});

it('menampilkan catatan revisi di linimasa admin', function () {
    [$invitation, $order, $token] = review();

    $this->post("/review/{$token}/revisi", ['items' => [
        ['section' => 'acara', 'note' => 'Jam akad jadi 08.00.'],
    ]]);

    $this->actingAs(User::factory()->create())
        ->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('timeline.0.revisions.0.note', 'Jam akad jadi 08.00.')
            ->where('timeline.0.revisions.0.label', 'Waktu & tempat acara'));
});

it('menyiapkan tautan review saat admin minta review', function () {
    $invitation = Invitation::factory()->create();
    $order = Order::factory()->create([
        'invitation_id' => $invitation->id,
        'status' => OrderStatus::InProgress,
    ]);

    $this->actingAs(User::factory()->create())
        ->post(route('admin.orders.status', $order), ['status' => 'in_review'])
        ->assertRedirect();

    // Tanpa ini admin harus ingat menekan tombol terpisah, dan alur berhenti
    // diam-diam kalau terlewat.
    expect($invitation->links()->usable()->where('type', MagicLinkType::Review)->count())->toBe(1);
});
