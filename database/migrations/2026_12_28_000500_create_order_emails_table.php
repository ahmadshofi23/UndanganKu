<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan email yang sudah dikirim ke customer.
 *
 * Bukan untuk audit, tapi supaya admin tahu. Tanpa ini tidak ada cara
 * membedakan "belum dikirim" dari "sudah dikirim kemarin", dan yang
 * terjadi adalah customer menerima pengingat yang sama tiga kali atau
 * tidak sama sekali.
 *
 * Alamatnya ikut disimpan: alamat customer bisa diperbaiki setelah email
 * terkirim, dan catatan yang ikut berubah tidak lagi mencatat apa pun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_emails', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('key', 32);
            $table->string('email', 255);
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('sent_at');
            $table->timestampsTz();

            $table->index(['order_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_emails');
    }
};
