<?php

declare(strict_types=1);

use App\Models\Invitation;
use App\Models\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->invitation = Invitation::where('slug', 'sage-arch')->firstOrFail();
});

it('menyajikan contoh tema di rute demo', function (): void {
    $this->get('/demo/sage-arch')->assertOk();
});

/*
 * themes.demo_slug menunjuk slug undangan, dan tidak ada apa pun yang
 * mencegahnya menunjuk slug milik pelanggan — baik salah ketik admin
 * maupun pelanggan yang kebetulan memilih alamat yang sama dengan
 * demo_slug sebuah tema. Rute demo tidak dijaga tamu: siapa pun boleh
 * membukanya tanpa token. Jadi penjaganya harus menolak, bukan
 * menyajikan undangan orang.
 *
 * Cabang ini tidak pernah dijalani satu test pun sampai sekarang —
 * ketahuan dari penanda yang dipasang di tiap cabang is_demo lalu
 * dijalankan bersama seluruh test.
 */
it('menolak undangan pelanggan yang slugnya sama dengan demo_slug tema', function (): void {
    $this->invitation->forceFill(['is_demo' => false])->save();

    $this->get('/demo/sage-arch')->assertNotFound();
});

it('tidak membocorkan isi undangan pelanggan lewat rute demo', function (): void {
    $this->invitation->forceFill(['is_demo' => false])->save();
    $nama = $this->invitation->persons()->firstOrFail()->full_name;

    $this->get('/demo/sage-arch')->assertDontSee($nama, escape: false);
});

it('memberi 404 untuk tema yang tidak punya demo_slug itu', function (): void {
    expect(Theme::where('demo_slug', 'tidak-ada')->exists())->toBeFalse();

    $this->get('/demo/tidak-ada')->assertNotFound();
});
