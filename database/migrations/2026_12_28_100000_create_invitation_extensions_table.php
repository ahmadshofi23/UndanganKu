<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat perpanjangan masa aktif.
 *
 * Bukan sekadar menimpa invitations.expires_at: begitu ditimpa, tidak
 * ada lagi cara menjawab "saya bayar untuk setahun, kenapa mati bulan
 * depan?". Tabel ini menyimpan keadaan sebelum dan sesudah tiap
 * perpanjangan beserta siapa yang melakukannya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitation_extensions', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();

            // Perpanjangan bisa gratis (itikad baik), jadi pembayarannya
            // opsional. Dihapusnya catatan bayar tidak boleh menghapus
            // bukti bahwa masa aktifnya pernah diperpanjang.
            $table->foreignId('payment_record_id')->nullable()
                ->constrained()->nullOnDelete();

            $table->unsignedSmallInteger('days');

            // Nullable: undangan yang belum pernah terbit tidak punya
            // tanggal kedaluwarsa sebelumnya.
            $table->timestampTz('from_expires_at')->nullable();
            $table->timestampTz('to_expires_at');

            $table->foreignId('extended_by')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->string('note', 500)->nullable();

            $table->timestampsTz();

            $table->index(['invitation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_extensions');
    }
};
