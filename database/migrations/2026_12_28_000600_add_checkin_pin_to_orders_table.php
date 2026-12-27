<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PIN petugas penerima tamu (dokumen 04 §6).
 *
 * Disimpan terenkripsi, bukan di-hash. PIN ini bukan kata sandi akun: ia
 * menjaga daftar tamu satu acara selama beberapa jam, dan admin harus bisa
 * membacanya lagi untuk memberitahu petugas kedua yang datang terlambat.
 * PIN yang di-hash memaksa admin membuat PIN baru untuk itu, dan PIN baru
 * mengeluarkan petugas yang sedang berjaga — tepat ketika antrean paling
 * panjang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->text('checkin_pin')->nullable()->after('admin_notes');
            $table->timestampTz('checkin_pin_set_at')->nullable()->after('checkin_pin');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['checkin_pin', 'checkin_pin_set_at']);
        });
    }
};
