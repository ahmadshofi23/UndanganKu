<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Potongan foto disimpan sebagai koordinat, bukan dengan memotong berkasnya.
 *
 * Customer mengunggah dari ponsel; kalau potongannya dipanggang ke dalam
 * berkas, membetulkannya berarti meminta mereka mengunggah ulang foto 6 MB
 * lewat data seluler. Dengan koordinat, membetulkan potongan hanya menggeser
 * bingkai — dan admin bisa membetulkannya sendiri tanpa menghubungi siapa
 * pun.
 *
 * Nilainya dinormalkan 0–1 terhadap foto asli yang sudah diluruskan EXIF,
 * supaya tidak ikut basi saat daftar lebar varian berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitation_media', function (Blueprint $table): void {
            $table->jsonb('crop')->nullable()->after('variants');
        });
    }

    public function down(): void
    {
        Schema::table('invitation_media', function (Blueprint $table): void {
            $table->dropColumn('crop');
        });
    }
};
