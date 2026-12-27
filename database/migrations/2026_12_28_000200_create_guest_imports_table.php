<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan satu kali impor tamu.
 *
 * Impor besar pindah ke antrean, dan begitu pindah hasilnya tidak bisa lagi
 * dikembalikan sebagai pesan di respons. Statusnya harus disimpan: customer
 * menutup tab, admin pindah halaman, dan "tadi berapa tamu yang masuk?"
 * adalah pertanyaan yang muncul berhari-hari kemudian.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_imports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16)->default('pending');
            $table->string('source', 16);
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('imported')->default(0);
            $table->unsignedInteger('skipped')->default(0);
            $table->foreignId('category_id')->nullable()
                ->constrained('guest_categories')->nullOnDelete();

            /*
             * Teks mentahnya disimpan supaya job bisa diulang tanpa
             * membawa 200 KB tempelan di muatan antrean, lalu dikosongkan
             * begitu selesai — daftar itu memuat nomor telepon tamu, dan
             * tidak ada gunanya disimpan dua kali setelah barisnya jadi.
             */
            $table->text('raw')->nullable();
            $table->jsonb('duplicates')->default(DB::raw("'[]'::jsonb"));
            $table->text('message')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['invitation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_imports');
    }
};
