<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Satu pesanan satu undangan, dijaga basis data.
 *
 * Dokumen 03 §orders sudah menyatakan `orders.invitation_id` dan
 * `invitations.order_id` wajib menunjuk satu sama lain, dan kedua model
 * menyelaraskannya saat disimpan. Tapi sinkronisasi di PHP hanya berlaku
 * untuk tulisan yang lewat model: pembaruan borongan, seeder, dan perbaikan
 * manual lewat SQL bisa menciptakan dua pesanan yang mengaku memiliki
 * undangan yang sama, dan separuh aplikasi akan menampilkan pesanan yang
 * berbeda untuk undangan yang sama tanpa satu pun pesan error.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->rapikanSematanTimpang();

        Schema::table('orders', function (Blueprint $table): void {
            // Postgres memperlakukan tiap NULL sebagai unik, jadi pesanan
            // yang belum punya undangan tidak saling menghalangi.
            $table->unique('invitation_id');
        });

        Schema::table('invitations', function (Blueprint $table): void {
            $table->unique('order_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropUnique(['invitation_id']);
        });

        Schema::table('invitations', function (Blueprint $table): void {
            $table->dropUnique(['order_id']);
        });
    }

    /**
     * Pasangan yang hanya terisi sebelah atau saling bertabrakan.
     *
     * Urutannya penting: sisi yang kosong dilengkapi dulu, baru sisa yang
     * benar-benar bertabrakan dilepas. Kebalikannya akan membuang pasangan
     * sah yang kebetulan baru terisi satu sisi.
     */
    private function rapikanSematanTimpang(): void
    {
        /*
         * 1. Undangan tanpa `order_id` yang diakui tepat satu pesanan:
         *    pasangannya nyata, hanya sisi baliknya yang belum ditulis.
         */
        DB::statement(<<<'SQL'
            UPDATE invitations i
            SET order_id = o.id
            FROM orders o
            WHERE i.order_id IS NULL
              AND o.invitation_id = i.id
              AND (SELECT count(*) FROM orders x WHERE x.invitation_id = i.id) = 1
        SQL);

        /*
         * 2. Pesanan yang menunjuk undangan yang mengaku milik pesanan lain.
         *    Sisi undangan yang menang: itu yang dibaca portal customer.
         */
        DB::statement(<<<'SQL'
            UPDATE orders o
            SET invitation_id = NULL
            WHERE o.invitation_id IS NOT NULL
              AND NOT EXISTS (
                  SELECT 1 FROM invitations i
                  WHERE i.id = o.invitation_id AND i.order_id = o.id
              )
        SQL);

        // 3. Sisa rujukan undangan yang tidak dibalas pesanannya.
        DB::statement(<<<'SQL'
            UPDATE invitations i
            SET order_id = NULL
            WHERE i.order_id IS NOT NULL
              AND NOT EXISTS (
                  SELECT 1 FROM orders o
                  WHERE o.id = i.order_id AND o.invitation_id = i.id
              )
        SQL);
    }
};
