<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Autentikasi dua faktor untuk dashboard (dokumen 12 §6).
 *
 * Rahasianya dan kode pemulihannya disimpan terenkripsi: siapa pun yang
 * bisa membaca tabel users tanpa ini bisa membangkitkan kode TOTP yang sah
 * selamanya, sehingga faktor keduanya tidak menambah apa-apa.
 *
 * `two_factor_confirmed_at` dipisah dari rahasianya karena rahasia yang
 * sudah dibuat tapi belum dibuktikan tidak boleh mengunci siapa pun keluar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('two_factor_secret')->nullable()->after('password');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestampTz('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
            ]);
        });
    }
};
