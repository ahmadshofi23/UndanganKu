<?php

namespace App\Providers;

use App\Services\Media\ImageProcessor;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ImageProcessor::class, fn () => ImageProcessor::make());

        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        //
    }

    /**
     * Batas pengiriman RSVP: per IP per undangan, bukan global, supaya satu
     * acara ramai tidak memblokir acara lain (dokumen 12 §3).
     */
    private function configureRateLimiting(): void
    {
        // 5 per jam per IP (dokumen 04 §1). Form ini membuat baris
        // pelanggan dan pesanan, jadi batasnya ketat.
        RateLimiter::for('order', fn (Request $request) => Limit::perHour(5)->by('order:'.$request->ip()));

        /*
         * Portal dibatasi per token, bukan per IP: satu keluarga sering
         * mengisi bergantian dari jaringan yang sama, dan batas per IP akan
         * mengunci mereka semua karena ulah satu orang (dokumen 12 §3).
         */
        RateLimiter::for('intake-save', fn (Request $request) => Limit::perHour(240)
            ->by('intake-save:'.$request->route('token')));

        RateLimiter::for('intake-media', fn (Request $request) => Limit::perHour(60)
            ->by('intake-media:'.$request->route('token')));

        RateLimiter::for('rsvp', fn (Request $request) => [
            Limit::perMinute(5)->by('rsvp:m:'.$request->ip().':'.$request->route('slug')),
            Limit::perHour(20)->by('rsvp:h:'.$request->ip().':'.$request->route('slug')),
        ]);
    }
}
