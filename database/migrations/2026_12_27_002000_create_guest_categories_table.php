<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);                  // Keluarga, Rekan Kerja, Tetangga
            $table->string('color', 9)->nullable();
            $table->text('wa_template')->nullable();     // menimpa template bawaan
            $table->smallInteger('sort_order')->default(0);
            $table->timestampsTz();

            $table->index(['invitation_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_categories');
    }
};
