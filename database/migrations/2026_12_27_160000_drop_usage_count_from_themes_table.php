<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Membuang `themes.usage_count`.
 *
 * Kolom ini dirancang sebagai denormalisasi untuk "tema terlaris", tapi tidak
 * ada satu pun kode yang menulisnya dan tidak ada yang membacanya, jadi
 * nilainya nol untuk semua tema sejak hari pertama. Penghitung yang tidak
 * dipelihara lebih berbahaya daripada tidak ada penghitung: angkanya terlihat
 * resmi dan cepat atau lambat ada yang memakainya untuk mengambil keputusan.
 *
 * Jumlah pemakaian dihitung langsung lewat relasi Theme::invitations().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('themes', function (Blueprint $table): void {
            $table->dropColumn('usage_count');
        });
    }

    public function down(): void
    {
        Schema::table('themes', function (Blueprint $table): void {
            $table->integer('usage_count')->default(0);
        });
    }
};
