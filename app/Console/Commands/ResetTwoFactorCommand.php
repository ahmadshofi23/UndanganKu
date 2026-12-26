<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Auth\TwoFactor;
use Illuminate\Console\Command;

/**
 * Melepas verifikasi dua langkah sebuah akun dari baris perintah.
 *
 * Admin yang kehilangan ponsel sekaligus kode pemulihannya tidak punya
 * jalan masuk lain, dan satu-satunya orang yang bisa menolong adalah yang
 * punya akses server. Tanpa perintah ini jalan itu berupa menyunting basis
 * data langsung, yang jauh lebih mudah salah.
 */
class ResetTwoFactorCommand extends Command
{
    protected $signature = 'undanganku:reset-dua-langkah {email}';

    protected $description = 'Melepas verifikasi dua langkah sebuah akun';

    public function handle(TwoFactor $twoFactor): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('Akun dengan email itu tidak ada.');

            return self::FAILURE;
        }

        if (! $twoFactor->isEnabled($user) && $user->two_factor_secret === null) {
            $this->line('Akun itu memang belum memakai verifikasi dua langkah.');

            return self::SUCCESS;
        }

        if (! $this->confirm("Lepas verifikasi dua langkah untuk {$user->email}?", default: false)) {
            $this->line('Dibatalkan.');

            return self::SUCCESS;
        }

        $twoFactor->disable($user);

        $this->info('Dilepas. Akun itu akan diminta memasangnya lagi saat masuk berikutnya.');

        return self::SUCCESS;
    }
}
