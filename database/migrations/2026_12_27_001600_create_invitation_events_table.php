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
        Schema::create('invitation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('key', 40);                 // akad, resepsi, tasyakuran
            $table->string('name', 80);
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);  // dasar countdown & og:description
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at')->nullable();     // null = "sampai selesai"
            $table->string('timezone', 40)->default('Asia/Jakarta');
            $table->string('venue_name', 160);
            $table->text('address')->nullable();
            $table->text('maps_url')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('static_map_path', 255)->nullable();
            $table->text('note')->nullable();
            $table->timestampsTz();

            $table->index(['invitation_id', 'sort_order']);
        });

        // Tepat satu acara utama per undangan
        DB::statement(
            'CREATE UNIQUE INDEX invitation_events_primary_unique
             ON invitation_events (invitation_id) WHERE is_primary'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_events');
    }
};
