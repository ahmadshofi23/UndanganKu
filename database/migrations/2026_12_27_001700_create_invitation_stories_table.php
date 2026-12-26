<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitation_stories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('date_label', 60)->nullable();
            $table->string('title', 120);
            $table->text('body')->nullable();
            $table->foreignId('media_id')->nullable()
                ->constrained('invitation_media')->nullOnDelete();
            $table->smallInteger('sort_order')->default(0);
            $table->timestampsTz();

            $table->index(['invitation_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_stories');
    }
};
