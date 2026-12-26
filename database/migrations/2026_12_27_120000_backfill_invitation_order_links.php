<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Samakan kembali relasi 1:1 yang tersimpan di dua kolom.
 *
 * Skema menaruh pasangan order–undangan di orders.invitation_id sekaligus
 * invitations.order_id, dan baris yang dibuat sebelum sinkronisasi di model
 * hanya mengisi salah satunya. Akibatnya portal customer tidak menemukan
 * pesanan apa pun: batas foto paket tidak terbaca dan portal tidak pernah
 * terkunci setelah data dikirim.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('
            UPDATE invitations
            SET order_id = orders.id
            FROM orders
            WHERE orders.invitation_id = invitations.id
              AND invitations.order_id IS DISTINCT FROM orders.id
        ');

        DB::statement('
            UPDATE orders
            SET invitation_id = invitations.id
            FROM invitations
            WHERE invitations.order_id = orders.id
              AND orders.invitation_id IS DISTINCT FROM invitations.id
        ');
    }

    public function down(): void
    {
        // Menyamakan data tidak perlu dibatalkan: kebalikannya adalah
        // mengembalikan ketidakcocokan.
    }
};
