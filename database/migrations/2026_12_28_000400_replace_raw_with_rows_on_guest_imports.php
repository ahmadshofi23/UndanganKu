<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Daftar tamu disimpan sebagai baris yang sudah di-parse, bukan teks mentah.
 *
 * Impor XLSX tidak bisa dirangkai ulang jadi teks berkoma: nama di daftar
 * tamu Indonesia sering mengandung koma ("Bpk. Budi, S.E."), dan
 * merangkainya ulang akan memecah satu nama jadi dua kolom. Dengan baris
 * yang sudah jadi, sumbernya — tempelan teks, CSV, atau XLSX — tidak lagi
 * jadi urusan job antrean, dan parsing hanya terjadi sekali.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guest_imports', function (Blueprint $table): void {
            $table->jsonb('rows')->nullable()->after('status');
            $table->dropColumn('raw');
        });
    }

    public function down(): void
    {
        Schema::table('guest_imports', function (Blueprint $table): void {
            $table->text('raw')->nullable();
            $table->dropColumn('rows');
        });
    }
};
