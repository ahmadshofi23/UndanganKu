<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        parent::boot();

        // Horizon::routeSmsNotificationsTo('15556667777');
        // Horizon::routeMailNotificationsTo('example@example.com');
        // Horizon::routeSlackNotificationsTo('slack-webhook-url', '#channel');
    }

    /**
     * Siapa yang boleh membuka Horizon.
     *
     * Ditentukan dari peran, bukan daftar email yang ditulis tangan: daftar
     * itu harus diubah dan dideploy ulang tiap kali ada admin baru, dan yang
     * terjadi adalah ia dibiarkan kosong sehingga tidak ada yang bisa masuk
     * di produksi — persis saat antrean perlu dilihat.
     *
     * Papan ini memperlihatkan muatan job, yang memuat data pelanggan.
     */
    protected function gate(): void
    {
        Gate::define('viewHorizon', function (?User $user = null): bool {
            return $user !== null && $user->is_active && $user->isAdmin();
        });
    }
}
