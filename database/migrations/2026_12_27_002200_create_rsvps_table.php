<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // RSVP dan ucapan sengaja digabung: satu form, satu baris (dokumen 03 §6)
        Schema::create('rsvps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 160);
            $table->string('attendance', 10)->nullable();  // null = hanya kirim ucapan
            $table->smallInteger('headcount')->default(1);
            $table->text('message')->nullable();
            $table->boolean('is_approved')->default(true);
            $table->boolean('is_pinned')->default(false);
            $table->string('ip_hash', 64)->nullable();        // SHA-256 + APP_KEY
            $table->string('user_agent_hash', 64)->nullable();
            $table->timestampsTz();

            $table->index(['invitation_id', 'created_at']);
            $table->index(['invitation_id', 'attendance']);
            $table->index(['ip_hash', 'created_at']);          // deteksi spam
        });

        // Satu tamu terdaftar hanya boleh punya satu RSVP (upsert, dokumen 04 §4)
        DB::statement(
            'CREATE UNIQUE INDEX rsvps_guest_unique ON rsvps (guest_id)
             WHERE guest_id IS NOT NULL'
        );

        // Daftar ucapan publik: hanya yang disetujui, pinned lebih dulu
        DB::statement(
            'CREATE INDEX rsvps_public_idx ON rsvps (invitation_id, is_pinned DESC, id DESC)
             WHERE is_approved'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('rsvps');
    }
};
