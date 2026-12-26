<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

it('menolak tamu membuka papan antrean', function () {
    // Papan ini memperlihatkan muatan job, yang memuat data pelanggan.
    $this->get('/horizon')->assertRedirect(route('login'));
});

it('menahan admin yang belum melewati faktor kedua', function () {
    $this->withTwoFactorChallenge();

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/horizon')->assertRedirect(route('two-factor.setup'));
});

it('hanya memberi gerbang kepada admin yang aktif', function () {
    $admin = User::factory()->admin()->create();
    $nonAdmin = User::factory()->create();
    $nonaktif = User::factory()->admin()->inactive()->create();

    expect(Gate::forUser($admin)->allows('viewHorizon'))->toBeTrue()
        ->and(Gate::forUser($nonAdmin)->allows('viewHorizon'))->toBeFalse()
        ->and(Gate::forUser($nonaktif)->allows('viewHorizon'))->toBeFalse()
        // Daftar email yang ditulis tangan harus diubah tiap kali ada admin
        // baru, dan yang terjadi adalah ia dibiarkan kosong.
        ->and(Gate::forUser(null)->allows('viewHorizon'))->toBeFalse();
});
