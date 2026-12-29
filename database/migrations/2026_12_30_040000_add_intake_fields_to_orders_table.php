<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jenis acara dan nama panggilan mempelai selama ini hanya ikut sebagai
 * teks bebas di catatan pesanan pertama. Undangan mewajibkan
 * `event_type_id`, jadi data yang dipilih pelanggan di formulir harus
 * tersimpan terstruktur — kalau tidak, admin terpaksa mengetik ulang
 * sesuatu yang sudah pernah dijawab pelanggan.
 *
 * Nullable, karena pesanan yang sudah ada memang tidak pernah
 * menyimpannya dan tidak ada sumber jujur untuk mengisinya surut.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('event_type_id')->nullable()->after('theme_id')
                ->constrained('event_types')->nullOnDelete();
            $table->string('party_a_nickname', 40)->nullable()->after('event_type_id');
            $table->string('party_b_nickname', 40)->nullable()->after('party_a_nickname');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('event_type_id');
            $table->dropColumn(['party_a_nickname', 'party_b_nickname']);
        });
    }
};
