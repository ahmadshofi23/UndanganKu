<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dipangkas setelah 90 hari oleh job (dokumen 12 §10)
        Schema::create('invitation_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $table->string('referrer', 255)->nullable();
            $table->string('device', 20)->nullable();     // mobile/desktop/tablet
            $table->timestampTz('created_at')->nullable();

            $table->index(['invitation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_visits');
    }
};
