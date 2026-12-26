<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('menolak kredensial salah dengan pesan yang sama', function () {
    User::factory()->create(['email' => 'admin@contoh.test', 'password' => bcrypt('rahasia-benar')]);

    $this->post('/masuk', ['email' => 'admin@contoh.test', 'password' => 'salah'])
        ->assertSessionHasErrors('email');

    expect(auth()->check())->toBeFalse();
});

it('tidak membocorkan apakah email terdaftar', function () {
    User::factory()->create(['email' => 'ada@contoh.test', 'password' => bcrypt('rahasia-benar')]);

    $adaTapiSalah = $this->post('/masuk', ['email' => 'ada@contoh.test', 'password' => 'salah'])
        ->assertSessionHasErrors('email');

    $this->flushSession();

    $tidakAda = $this->post('/masuk', ['email' => 'tidakada@contoh.test', 'password' => 'salah'])
        ->assertSessionHasErrors('email');

    // Pesan identik: beda pesan memberi tahu penyerang email mana yang valid.
    expect(session('errors')?->first('email'))
        ->toBe($adaTapiSalah->getSession()->get('errors')?->first('email'));
    expect($tidakAda->getSession()->get('errors')->first('email'))
        ->toBe($adaTapiSalah->getSession()->get('errors')->first('email'));
});

it('menolak user nonaktif walau kata sandinya benar', function () {
    User::factory()->inactive()->create([
        'email' => 'nonaktif@contoh.test',
        'password' => bcrypt('rahasia-benar'),
    ]);

    $this->post('/masuk', ['email' => 'nonaktif@contoh.test', 'password' => 'rahasia-benar'])
        ->assertSessionHasErrors('email');

    expect(auth()->check())->toBeFalse();
});

it('mencatat waktu masuk terakhir', function () {
    $user = User::factory()->create(['email' => 'aktif@contoh.test', 'password' => bcrypt('rahasia-benar')]);

    expect($user->last_login_at)->toBeNull();

    $this->post('/masuk', ['email' => 'aktif@contoh.test', 'password' => 'rahasia-benar'])
        ->assertRedirect();

    expect($user->fresh()->last_login_at)->not->toBeNull();
});

it('mengunci setelah lima percobaan gagal', function () {
    User::factory()->create(['email' => 'target@contoh.test', 'password' => bcrypt('rahasia-benar')]);

    foreach (range(1, 5) as $ignored) {
        $this->post('/masuk', ['email' => 'target@contoh.test', 'password' => 'salah']);
        $this->flushSession();
    }

    // Percobaan keenam ditolak bahkan dengan kata sandi yang benar.
    $this->post('/masuk', ['email' => 'target@contoh.test', 'password' => 'rahasia-benar'])
        ->assertSessionHasErrors('email');

    expect(auth()->check())->toBeFalse();
});

it('mengarahkan tamu ke halaman masuk', function () {
    $this->get('/admin')->assertRedirect('/masuk');
});

it('mengeluarkan user yang dinonaktifkan di tengah sesi', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/admin')->assertOk();

    $user->forceFill(['is_active' => false])->save();

    $this->actingAs($user)->get('/admin')->assertRedirect('/masuk');
});
