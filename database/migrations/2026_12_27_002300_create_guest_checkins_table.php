<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_checkins', function (Blueprint $table) {
            $table->id();
            // Satu tamu satu check-in; perubahan jumlah lewat update
            $table->foreignId('guest_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestampTz('checked_in_at');
            $table->string('checked_in_by', 80)->nullable();   // nama petugas
            $table->smallInteger('headcount')->default(1);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_checkins');
    }
};
