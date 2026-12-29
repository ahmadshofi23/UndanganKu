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

/*
 * Tiap enam jam sesuai dokumen 15 §7. withoutOverlapping karena dump basis
 * data yang besar bisa berjalan lebih lama dari jeda jadwalnya.
 */
Schedule::command('undanganku:cadangkan')
    ->everySixHours()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->runInBackground();

/*
 * Retensi dokumen 12 §10. Dijalankan dini hari waktu Jakarta: tamu
 * paling jarang membuka undangan pada jam itu, dan penghapusan baris
 * kunjungan menyentuh tabel yang sama dengan pencatatan kunjungan.
 */
Schedule::command('undanganku:pangkas')
    ->dailyAt('03:30')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
