<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Pagi hari waktu Jakarta: cukup awal untuk ditindaklanjuti hari itu juga,
 * dan tidak membangunkan siapa pun dengan notifikasi tengah malam.
 */
Schedule::command('undanganku:kirim-pengingat')
    ->dailyAt('08:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
