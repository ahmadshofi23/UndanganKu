<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Magic link portal data & review (dokumen 12 §1)
        Schema::create('invitation_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('token', 64)->unique();     // acak 32 byte base62
            $table->timestampTz('expires_at');
            $table->timestampTz('used_at')->nullable();
            $table->integer('open_count')->default(0);
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampsTz();

            $table->index(['invitation_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_links');
    }
};
