<?php

declare(strict_types=1);

use App\Jobs\RecordInvitationVisit;
use App\Models\Invitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->invitation = Invitation::where('slug', 'sage-arch')->firstOrFail();
});

/*
 * Seluruh undangan di data demo bertanda is_demo, dan pencatatan
 * kunjungan justru hanya berjalan untuk yang bukan demo. Satu cabang
 * yang tidak pernah dijalani siapa pun: di sana ::for() yang
 * mengembalikan instance disambung ->dispatch(), padahal
 * Dispatchable::dispatch() itu statis — jadi yang terpanggil adalah job
 * kedua tanpa argumen, dan setiap tamu undangan sungguhan menerima 500.
 */
it('menyajikan undangan sungguhan, bukan 500', function (): void {
    $this->invitation->forceFill(['is_demo' => false])->save();
    $tamu = $this->invitation->guests()->firstOrFail();

    $this->get("/sage-arch?to={$tamu->token}")
        ->assertOk()
        ->assertSee($tamu->name, escape: false);
});

it('mencatat kunjungan undangan sungguhan beserta tamunya', function (): void {
    Queue::fake();

    $this->invitation->forceFill(['is_demo' => false])->save();
    $tamu = $this->invitation->guests()->firstOrFail();

    $this->get("/sage-arch?to={$tamu->token}")->assertOk();

    Queue::assertPushed(RecordInvitationVisit::class);
});

/*
 * Kunjungan ke contoh tema di etalase bukan kunjungan tamu, dan
 * mencampurnya ke statistik pelanggan membuat angkanya bohong.
 */
it('tidak mencatat kunjungan ke undangan demo', function (): void {
    Queue::fake();

    expect($this->invitation->is_demo)->toBeTrue();

    $this->get('/sage-arch')->assertOk();

    Queue::assertNotPushed(RecordInvitationVisit::class);
});
