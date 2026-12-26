<?php

declare(strict_types=1);

use App\Models\Invitation;
use App\Models\Rsvp;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->invitation = Invitation::where('slug', 'sage-arch')->firstOrFail();
});

// ------------------------------------------------------------------ ucapan

it('memberikan ucapan halaman per halaman', function () {
    Rsvp::factory()->count(25)->for($this->invitation)->create([
        'is_approved' => true,
        'message' => 'Selamat',
    ]);

    $pertama = $this->getJson('/u/sage-arch/ucapan')->assertOk();

    expect($pertama->json('data'))->toHaveCount(10)
        ->and($pertama->json('meta.has_more'))->toBeTrue();

    $kedua = $this->getJson('/u/sage-arch/ucapan?before='.$pertama->json('meta.next_before'))
        ->assertOk();

    // Keyset pagination: halaman tidak boleh tumpang tindih.
    $idPertama = collect($pertama->json('data'))->pluck('id');
    $idKedua = collect($kedua->json('data'))->pluck('id');

    expect($idPertama->intersect($idKedua))->toBeEmpty();
});

it('tidak memberikan ucapan yang belum disetujui', function () {
    $tersembunyi = Rsvp::factory()->for($this->invitation)->create([
        'is_approved' => false,
        'message' => 'Ucapan menunggu moderasi',
    ]);

    $ids = collect($this->getJson('/u/sage-arch/ucapan')->json('data'))->pluck('id');

    expect($ids)->not->toContain($tersembunyi->id);
});

it('tidak memberikan baris tanpa pesan', function () {
    $kosong = Rsvp::factory()->for($this->invitation)->create([
        'is_approved' => true,
        'message' => null,
    ]);

    $ids = collect($this->getJson('/u/sage-arch/ucapan')->json('data'))->pluck('id');

    expect($ids)->not->toContain($kosong->id);
});

// ------------------------------------------------------------------ hadiah

it('memberikan rekening hanya lewat endpoint hadiah', function () {
    $response = $this->getJson('/u/sage-arch/hadiah')->assertOk();

    expect($response->json('data'))->not->toBeEmpty()
        ->and($response->json('data.0'))->toHaveKeys(['type', 'provider', 'account_number']);
});

it('melarang cache pada jawaban hadiah', function () {
    $this->getJson('/u/sage-arch/hadiah')->assertHeader('Cache-Control', 'no-store, private');
});

// ---------------------------------------------------------------- kalender

it('memberikan berkas ics yang sah', function () {
    $event = $this->invitation->events()->first();

    $response = $this->get("/u/sage-arch/kalender/{$event->id}")
        ->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8');

    $ics = $response->getContent();

    expect($ics)->toStartWith("BEGIN:VCALENDAR\r\n")
        ->toContain('BEGIN:VEVENT')
        ->toContain('END:VCALENDAR')
        // Waktu ics selalu UTC, bukan waktu lokal acara.
        ->toContain('DTSTART:'.$event->starts_at->utc()->format('Ymd\THis\Z'))
        ->toContain('SUMMARY:Akad Nikah');
});

it('menolak acara milik undangan lain', function () {
    $lain = Invitation::where('slug', 'gold-luxe')->firstOrFail()->events()->first();

    $this->get("/u/sage-arch/kalender/{$lain->id}")->assertNotFound();
});
