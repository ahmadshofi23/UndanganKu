<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TwoFactorController extends Controller
{
    public function __construct(
        private readonly TwoFactor $twoFactor,
    ) {}

    /** Halaman pemasangan: QR, rahasia, dan kode pemulihan. */
    public function setup(Request $request): Response|RedirectResponse
    {
        $user = $this->user($request);

        if ($this->twoFactor->isEnabled($user)) {
            return redirect()->route('two-factor.manage');
        }

        if ($user->two_factor_secret === null) {
            $this->twoFactor->generate($user);
            $user->refresh();
        }

        return Inertia::render('Auth/TwoFactorSetup', [
            'qr' => $this->twoFactor->qrSvg($user),
            // Ditampilkan supaya aplikasi autentikator tanpa kamera tetap
            // bisa dipakai.
            'secret' => $user->two_factor_secret,
            'recoveryCodes' => $this->twoFactor->recoveryCodesFor($user),
            'required' => $user->isAdmin(),
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        $validated = $request->validate(['code' => ['required', 'string', 'max:10']]);

        if (! $this->twoFactor->confirm($user, $validated['code'])) {
            throw ValidationException::withMessages([
                'code' => 'Kode itu tidak cocok. Periksa lagi aplikasi autentikator Anda.',
            ]);
        }

        $request->session()->put('two_factor_passed', true);

        return redirect()->route('admin.dashboard')
            ->with('success', 'Verifikasi dua langkah aktif. Simpan kode pemulihan Anda di tempat aman.');
    }

    /** Layar verifikasi saat masuk. */
    public function challenge(Request $request): Response|RedirectResponse
    {
        $user = $this->user($request);

        if (! $this->twoFactor->isEnabled($user)) {
            return redirect()->route('two-factor.setup');
        }

        if ($request->session()->get('two_factor_passed') === true) {
            return redirect()->route('admin.dashboard');
        }

        return Inertia::render('Auth/TwoFactorChallenge');
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        $validated = $request->validate(['code' => ['required', 'string', 'max:20']]);

        /*
         * Dibatasi per pengguna: TOTP hanya enam digit, jadi tanpa batas
         * percobaan faktor kedua bisa ditebak paksa dalam hitungan menit.
         */
        $key = 'two-factor:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'code' => 'Terlalu banyak percobaan. Coba lagi dalam '
                    .ceil(RateLimiter::availableIn($key) / 60).' menit.',
            ]);
        }

        if (! $this->twoFactor->verify($user, $validated['code'])) {
            RateLimiter::hit($key, 300);

            throw ValidationException::withMessages([
                'code' => 'Kode itu tidak cocok.',
            ]);
        }

        RateLimiter::clear($key);

        // Diputar ulang supaya kode yang tertangkap di sesi lama tidak bisa
        // dipakai lagi.
        $request->session()->regenerate();
        $request->session()->put('two_factor_passed', true);

        return redirect()->intended(route('admin.dashboard'));
    }

    /** Halaman kelola untuk yang sudah mengaktifkannya. */
    public function manage(Request $request): Response
    {
        $user = $this->user($request);

        return Inertia::render('Auth/TwoFactorManage', [
            'enabled' => $this->twoFactor->isEnabled($user),
            'required' => $user->isAdmin(),
            'recoveryCodes' => $this->twoFactor->recoveryCodesFor($user),
            'confirmedAt' => $user->two_factor_confirmed_at?->translatedFormat('j F Y, H.i'),
        ]);
    }

    public function regenerate(Request $request): RedirectResponse
    {
        $this->twoFactor->regenerateRecoveryCodes($this->user($request));

        return back()->with('success', 'Kode pemulihan baru dibuat. Yang lama tidak berlaku lagi.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        // Admin wajib memakainya; mematikannya lewat jalur ini akan membuat
        // kewajiban itu jadi hiasan.
        if ($user->isAdmin()) {
            return back()->withErrors([
                'two_factor' => 'Verifikasi dua langkah wajib untuk peran admin dan tidak bisa dimatikan.',
            ]);
        }

        $request->validate(['password' => ['required', 'current_password']]);

        $this->twoFactor->disable($user);
        $request->session()->forget('two_factor_passed');

        return back()->with('success', 'Verifikasi dua langkah dimatikan.');
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
