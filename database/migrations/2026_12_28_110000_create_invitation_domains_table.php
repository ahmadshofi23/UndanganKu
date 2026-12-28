<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitation_domains', function (Blueprint $table): void {
            $table->id();

            // Satu undangan satu domain: menerbitkan dua alamat untuk
            // satu undangan tidak ada gunanya dan membuat tautan yang
            // dibagikan tamu jadi dua versi.
            $table->foreignId('invitation_id')->unique()->constrained()->cascadeOnDelete();

            /*
             * 253 adalah batas panjang nama host. Disimpan huruf kecil
             * dan sudah punycode, jadi unique-nya cukup di kolom ini —
             * tidak perlu indeks fungsional seperti pada slug.
             */
            $table->string('host', 253)->unique();

            $table->string('verification_token', 64);
            $table->timestampTz('verified_at')->nullable();

            // Supaya admin tahu apakah kegagalan tadi baru saja atau
            // sudah lama tidak pernah dicoba lagi.
            $table->timestampTz('last_checked_at')->nullable();

            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_domains');
    }
};
