<?php

declare(strict_types=1);

use App\Enums\Attendance;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\Rsvp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->invitation = Invitation::where('slug', 'sage-arch')->firstOrFail();
    RateLimiter::clear('rsvp');
});

function kirimRsvp(array $override = []): TestResponse
{
    return test()->postJson('/u/sage-arch/rsvp', array_merge([
        'name' => 'Ahmad Shofi',
        'attendance' => 'hadir',
        'headcount' => 2,
        'message' => 'Selamat berbahagia',
    ], $override));
}

it('menerima konfirmasi kehadiran', function () {
    kirimRsvp()
        ->assertCreated()
        ->assertJsonPath('data.name', 'Ahmad Shofi')
        ->assertJsonPath('data.attendance', 'hadir');

    expect(Rsvp::where('name', 'Ahmad Shofi')->exists())->toBeTrue();
});

it('menyegarkan penghitung ucapan', function () {
    $sebelum = $this->invitation->wishes_count;

    kirimRsvp()->assertCreated();

    expect($this->invitation->fresh()->wishes_count)->toBe($sebelum + 1);
});

it('memperbarui baris yang sama bila tamu terdaftar mengirim ulang', function () {
    $guest = Guest::factory()->for($this->invitation)->create();

    kirimRsvp(['guest_token' => $guest->token, 'attendance' => 'hadir'])->assertCreated();
    kirimRsvp(['guest_token' => $guest->token, 'attendance' => 'tidak'])->assertCreated();

    $rsvps = Rsvp::where('guest_id', $guest->id)->get();

    expect($rsvps)->toHaveCount(1)
        ->and($rsvps->first()->attendance)->toBe(Attendance::Tidak);
});

it('menolak kiriman yang mengisi honeypot', function () {
    kirimRsvp(['website' => 'http://spam.example'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('website');

    expect(Rsvp::where('name', 'Ahmad Shofi')->exists())->toBeFalse();
});

it('memvalidasi masukan', function (array $payload, string $field) {
    kirimRsvp($payload)->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'nama kosong' => [['name' => ''], 'name'],
    'nama terlalu pendek' => [['name' => 'a'], 'name'],
    'kehadiran kosong' => [['attendance' => ''], 'attendance'],
    'kehadiran tak dikenal' => [['attendance' => 'mungkin'], 'attendance'],
    'jumlah berlebihan' => [['headcount' => 99], 'headcount'],
    'pesan kepanjangan' => [['message' => str_repeat('a', 1001)], 'message'],
]);

it('tidak mencatat jumlah tamu bila menyatakan tidak hadir', function () {
    kirimRsvp(['attendance' => 'tidak', 'headcount' => 1])->assertCreated();

    expect(Rsvp::latest('id')->first()->headcount)->toBe(0);
});

it('mengabaikan jumlah tamu yang tertinggal saat beralih ke tidak hadir', function () {
    // Tamu yang sempat memilih "Hadir" lalu berpindah ke "Tidak Hadir" tetap
    // mengirim nilai select lama. Itu bukan kesalahan mereka, jadi server
    // menolkannya diam-diam, bukan menolak kirimannya.
    kirimRsvp(['attendance' => 'tidak', 'headcount' => 3])->assertCreated();

    expect(Rsvp::latest('id')->first()->headcount)->toBe(0);
});

it('membersihkan nama sebelum menyimpan', function () {
    kirimRsvp(['name' => '<script>alert(1)</script>Budi'])->assertCreated();

    expect(Rsvp::latest('id')->first()->name)->toBe('alert1Budi');
});

it('menyimpan IP sebagai hash, bukan teks biasa', function () {
    kirimRsvp()->assertCreated();

    $rsvp = Rsvp::latest('id')->first();

    expect($rsvp->ip_hash)->toHaveLength(64)
        ->and($rsvp->ip_hash)->not->toContain('127.0.0.1');
});

it('menahan ucapan bila moderasi dinyalakan', function () {
    $settings = $this->invitation->settings;
    $settings['wishes_auto_approve'] = false;
    $this->invitation->forceFill(['settings' => $settings])->save();

    kirimRsvp()->assertCreated()->assertJsonPath('data.is_approved', false);

    expect(Rsvp::latest('id')->first()->is_approved)->toBeFalse();
});

it('menolak kiriman bila rsvp ditutup', function () {
    $settings = $this->invitation->settings;
    $settings['rsvp_enabled'] = false;
    $this->invitation->forceFill(['settings' => $settings])->save();

    kirimRsvp()->assertStatus(422);
});

it('membatasi laju kiriman per IP', function () {
    // Lima kiriman per menit; yang keenam ditolak (dokumen 12 §3).
    for ($i = 1; $i <= 5; $i++) {
        kirimRsvp(['name' => "Tamu {$i}"])->assertCreated();
    }

    kirimRsvp(['name' => 'Tamu 6'])->assertStatus(429);
});

it('menolak rsvp ke undangan yang tidak ada', function () {
    $this->postJson('/u/tidak-ada/rsvp', ['name' => 'Budi', 'attendance' => 'hadir'])
        ->assertNotFound();
});
