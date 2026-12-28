<?php

declare(strict_types=1);

use App\Models\User;
use App\Services\Auth\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use PragmaRX\Google2FA\Google2FA;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Test ini menguji faktor keduanya sendiri, jadi jalur pintas untuk
    // test fitur admin harus dimatikan.
    $this->withTwoFactorChallenge();
});

function kodeSah(User $user): string
{
    return app(Google2FA::class)->getCurrentOtp($user->two_factor_secret);
}

function adminDenganDuaLangkah(): User
{
    $user = User::factory()->admin()->create();

    app(TwoFactor::class)->generate($user);
    $user->refresh();
    app(TwoFactor::class)->confirm($user, kodeSah($user));

    return $user->refresh();
}

it('mengarahkan admin yang belum memasang dua langkah ke halaman pemasangan', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('two-factor.setup'));
});

it('menahan admin yang sudah memasang sampai kodenya dibuktikan', function () {
    $admin = adminDenganDuaLangkah();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('two-factor.challenge'));
});

it('meloloskan admin setelah kode yang benar', function () {
    $admin = adminDenganDuaLangkah();

    $this->actingAs($admin)
        ->post(route('two-factor.verify'), ['code' => kodeSah($admin)])
        ->assertRedirect(route('admin.dashboard'));

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
});

it('menolak kode yang salah', function () {
    $admin = adminDenganDuaLangkah();

    $this->actingAs($admin)
        ->post(route('two-factor.verify'), ['code' => '000000'])
        ->assertSessionHasErrors('code');

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('two-factor.challenge'));
});

it('menerima kode pemulihan dan menghabiskannya sekali pakai', function () {
    $admin = adminDenganDuaLangkah();
    $kode = app(TwoFactor::class)->recoveryCodesFor($admin)[0];

    $this->actingAs($admin)
        ->post(route('two-factor.verify'), ['code' => $kode])
        ->assertRedirect(route('admin.dashboard'));

    // Kode pemulihan yang masih berlaku setelah dipakai adalah kata sandi
    // kedua yang tertulis di secarik kertas.
    expect(app(TwoFactor::class)->recoveryCodesFor($admin->refresh()))
        ->not->toContain($kode)
        ->toHaveCount(7);
});

it('membatasi percobaan kode', function () {
    $admin = adminDenganDuaLangkah();
    RateLimiter::clear('two-factor:'.$admin->id);

    foreach (range(1, 5) as $i) {
        $this->actingAs($admin)->post(route('two-factor.verify'), ['code' => '000000']);
    }

    // Kode TOTP hanya enam digit: tanpa batas percobaan, faktor keduanya
    // bisa ditebak paksa dalam hitungan menit.
    $this->actingAs($admin)
        ->post(route('two-factor.verify'), ['code' => kodeSah($admin)])
        ->assertSessionHasErrors('code');

    RateLimiter::clear('two-factor:'.$admin->id);
});

it('mewajibkan bukti ulang tiap kali masuk', function () {
    $admin = adminDenganDuaLangkah();
    $admin->forceFill(['password' => 'rahasia-sekali'])->save();

    $this->actingAs($admin)->post(route('two-factor.verify'), ['code' => kodeSah($admin)]);
    $this->post(route('logout'));

    $this->post(route('login'), ['email' => $admin->email, 'password' => 'rahasia-sekali']);

    // regenerate() hanya mengganti id sesi dan membawa isinya ikut, jadi
    // bendera dari sesi sebelumnya tidak boleh meloloskan login berikutnya.
    $this->get(route('admin.dashboard'))->assertRedirect(route('two-factor.challenge'));
});

it('menyimpan rahasia dan kode pemulihan dalam bentuk terenkripsi', function () {
    $admin = adminDenganDuaLangkah();

    $mentah = DB::table('users')->where('id', $admin->id)->first();

    expect($mentah->two_factor_secret)->not->toBe($admin->two_factor_secret)
        ->and($mentah->two_factor_recovery_codes)
        ->not->toContain(app(TwoFactor::class)->recoveryCodesFor($admin)[0]);
});

it('tidak membiarkan admin mematikan dua langkah', function () {
    $admin = adminDenganDuaLangkah();

    $this->actingAs($admin)->post(route('two-factor.verify'), ['code' => kodeSah($admin)]);
    $this->actingAs($admin)->delete(route('two-factor.destroy'))->assertSessionHasErrors('two_factor');

    expect(app(TwoFactor::class)->isEnabled($admin->refresh()))->toBeTrue();
});

it('tidak membocorkan rahasia lewat serialisasi model', function () {
    $admin = adminDenganDuaLangkah();

    expect($admin->toArray())
        ->not->toHaveKey('two_factor_secret')
        ->not->toHaveKey('two_factor_recovery_codes');
});

it('melepas dua langkah lewat baris perintah', function () {
    $admin = adminDenganDuaLangkah();

    // Admin yang kehilangan ponsel sekaligus kode pemulihannya tidak punya
    // jalan masuk lain selain lewat orang yang memegang server.
    $this->artisan('undanganku:reset-dua-langkah', ['email' => $admin->email])
        ->expectsConfirmation("Lepas verifikasi dua langkah untuk {$admin->email}?", 'yes')
        ->assertSuccessful();

    expect(app(TwoFactor::class)->isEnabled($admin->refresh()))->toBeFalse();
});

it('tidak melepas apa pun bila tidak dikonfirmasi', function () {
    $admin = adminDenganDuaLangkah();

    $this->artisan('undanganku:reset-dua-langkah', ['email' => $admin->email])
        ->expectsConfirmation("Lepas verifikasi dua langkah untuk {$admin->email}?", 'no')
        ->assertSuccessful();

    expect(app(TwoFactor::class)->isEnabled($admin->refresh()))->toBeTrue();
});

it('mengeluh bila emailnya tidak ada', function () {
    $this->artisan('undanganku:reset-dua-langkah', ['email' => 'bukan@siapa.test'])
        ->assertFailed();
});

it('melewatkan faktor kedua saat TWO_FACTOR_REQUIRED dimatikan di luar produksi', function () {
    config(['undanganku.two_factor_required' => false]);

    $admin = adminDenganDuaLangkah();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk();
});

it('tetap mewajibkan faktor kedua di produksi walau TWO_FACTOR_REQUIRED dimatikan', function () {
    config(['undanganku.two_factor_required' => false, 'app.env' => 'production']);
    app()->detectEnvironment(fn (): string => 'production');

    $admin = adminDenganDuaLangkah();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('two-factor.challenge'));
});
