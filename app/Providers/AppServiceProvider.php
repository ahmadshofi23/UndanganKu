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

        /*
         * PIN hanya enam angka, jadi yang membuatnya cukup adalah batas
         * ini. Dibatasi per kode acara, bukan per IP: petugas satu meja
         * berbagi hotspot, dan pembatasan per IP akan mengunci mereka
         * semua karena satu orang salah ketik. Batas per IP ditumpuk di
         * atasnya supaya satu penebak tidak bisa menyapu banyak acara.
         */
        RateLimiter::for('scan-auth', fn (Request $request) => [
            Limit::perHour(10)->by('scan-auth:order:'.$request->route('order')),
            Limit::perHour(30)->by('scan-auth:ip:'.$request->ip()),
        ]);

        // 600 per jam per sesi petugas (dokumen 04 §1). Longgar: setelah
        // sinyal pulih, antrean luring mengirim banyak catatan sekaligus.
        RateLimiter::for('scan-checkin', fn (Request $request) => Limit::perHour(600)
            ->by('scan-checkin:'.$request->session()->getId().':'.$request->route('order')));

        RateLimiter::for('rsvp', fn (Request $request) => [
            Limit::perMinute(5)->by('rsvp:m:'.$request->ip().':'.$request->route('slug')),
            Limit::perHour(20)->by('rsvp:h:'.$request->ip().':'.$request->route('slug')),
        ]);
    }
}
