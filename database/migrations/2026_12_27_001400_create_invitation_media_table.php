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
        Schema::create('invitation_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('collection', 20);
            $table->string('disk', 20)->default('public');
            $table->string('path', 255);                       // berkas asli
            $table->jsonb('variants')->default(DB::raw("'{}'::jsonb")); // {"400":"...webp",...}
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->integer('bytes')->default(0);
            $table->smallInteger('sort_order')->default(0);
            $table->string('caption', 200)->nullable();
            $table->timestampTz('processed_at')->nullable();   // null = varian belum jadi
            $table->timestampsTz();

            $table->index(['invitation_id', 'collection', 'sort_order']);
        });

        // Media yang masih menunggu diproses job (panel "Butuh Tindakan")
        DB::statement(
            'CREATE INDEX invitation_media_unprocessed_idx ON invitation_media (created_at)
             WHERE processed_at IS NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_media');
    }
};
