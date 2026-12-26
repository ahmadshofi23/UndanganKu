<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan pengingat yang sudah dikirim.
 *
 * Perintah penjadwal berjalan tiap hari, jadi tanpa catatan ini pesanan yang
 * tertahan akan dikirimi pengingat yang sama setiap hari sampai customer
 * memblokir nomornya. Unik per (pesanan, jenis) supaya satu jenis hanya
 * sekali, dan kolomnya cukup untuk tahu kapan terakhir dikirim.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 30);
            $table->timestampTz('sent_at');
            $table->timestampsTz();

            $table->unique(['order_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_reminders');
    }
};
