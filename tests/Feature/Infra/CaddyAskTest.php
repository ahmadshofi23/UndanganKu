<?php

declare(strict_types=1);

use App\Models\Invitation;
use App\Models\InvitationDomain;
use App\Services\Invitation\CustomDomainResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->undangan = Invitation::where('slug', 'sage-arch')->firstOrFail();
});

function tanyaCaddy(string $host): TestResponse
{
    return test()->get(route('caddy.ask', ['domain' => $host]));
}

function domainTerverifikasi(string $host): InvitationDomain
{
    return InvitationDomain::create([
        'invitation_id' => test()->undangan->id,
        'host' => $host,
        'verification_token' => InvitationDomain::freshToken(),
        'verified_at' => now(),
    ]);
}

it('mengizinkan domain aplikasi sendiri', function () {
    // Justru host inilah yang paling butuh sertifikat, padahal ia tidak
    // pernah tercatat sebagai domain kustom.
    tanyaCaddy((string) parse_url((string) config('app.url'), PHP_URL_HOST))->assertOk();
});

it('mengizinkan domain kustom yang sudah terverifikasi', function () {
    domainTerverifikasi('ayu-rizky.com');

    tanyaCaddy('ayu-rizky.com')->assertOk();
});

it('menolak domain yang belum terverifikasi', function () {
    /*
     * Inti gerbangnya: pelanggan bisa menyimpan domain apa pun sebelum
     * membuktikan kepemilikannya lewat TXT. Kalau yang begitu diizinkan,
     * siapa pun tinggal menyimpan domain orang lain dan membuat kami
     * meminta sertifikat atas namanya.
     */
    InvitationDomain::create([
        'invitation_id' => $this->undangan->id,
        'host' => 'belum-terbukti.com',
        'verification_token' => InvitationDomain::freshToken(),
        'verified_at' => null,
    ]);

    tanyaCaddy('belum-terbukti.com')->assertNotFound();
});

it('menolak domain yang tidak dikenal sama sekali', function () {
    tanyaCaddy('entah-siapa.com')->assertNotFound();
});

it('menolak permintaan tanpa domain', function () {
    $this->get(route('caddy.ask'))->assertStatus(400);
});

it('menolak domain yang tidak sah', function () {
    tanyaCaddy('bukan domain')->assertStatus(400);
    tanyaCaddy('203.0.113.9')->assertStatus(400);
});

it('menyamakan bentuk host sebelum memutuskan', function () {
    // Caddy mengirim host apa adanya; huruf besar dan titik di belakang
    // keduanya sah di DNS dan tidak boleh membuat sertifikat gagal terbit.
    domainTerverifikasi('ayu-rizky.com');

    tanyaCaddy('AYU-RIZKY.COM')->assertOk();
    tanyaCaddy('ayu-rizky.com.')->assertOk();
});

it('berhenti mengizinkan setelah domain dilepas', function () {
    $domain = domainTerverifikasi('ayu-rizky.com');
    tanyaCaddy('ayu-rizky.com')->assertOk();

    $domain->delete();
    app(CustomDomainResolver::class)->forget('ayu-rizky.com');

    tanyaCaddy('ayu-rizky.com')->assertNotFound();
});
