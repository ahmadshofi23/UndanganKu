<?php

namespace Tests;

use App\Models\User;
use App\Services\Auth\TwoFactor;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Apakah admin yang di-`actingAs` langsung dianggap lolos faktor kedua.
     *
     * Dashboard mewajibkan verifikasi dua langkah, jadi tanpa ini setiap
     * test fitur admin akan berhenti di layar verifikasi dan menguji
     * middleware, bukan fitur yang dimaksud. Test yang memang menguji
     * faktor kedua mematikannya lewat withTwoFactorChallenge().
     */
    protected bool $bypassTwoFactor = true;

    /** Jalankan faktor kedua betulan untuk test ini. */
    public function withTwoFactorChallenge(): static
    {
        $this->bypassTwoFactor = false;

        return $this;
    }

    public function actingAs(Authenticatable $user, $guard = null): static
    {
        parent::actingAs($user, $guard);

        if ($this->bypassTwoFactor && $user instanceof User && $user->isAdmin()) {
            if (! app(TwoFactor::class)->isEnabled($user)) {
                $user->forceFill(['two_factor_confirmed_at' => now()])->save();

                if ($user->two_factor_secret === null) {
                    app(TwoFactor::class)->generate($user);
                    $user->forceFill(['two_factor_confirmed_at' => now()])->save();
                }
            }

            $this->withSession(['two_factor_passed' => true]);
        }

        return $this;
    }
}
