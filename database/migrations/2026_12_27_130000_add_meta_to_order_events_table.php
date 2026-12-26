<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tempat payload terstruktur pada jejak pesanan.
 *
 * Catatan revisi customer berbentuk daftar {section, note}. Rancangan awal
 * menaruhnya sebagai JSON di kolom `note`, tapi `note` itulah yang
 * ditampilkan apa adanya di linimasa dashboard — admin akan membaca JSON
 * mentah. Jadi `note` tetap kalimat untuk manusia, dan bentuk terstrukturnya
 * pindah ke sini supaya dashboard bisa menyusunnya jadi checklist.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_events', function (Blueprint $table): void {
            $table->jsonb('meta')->nullable()->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('order_events', function (Blueprint $table): void {
            $table->dropColumn('meta');
        });
    }
};
