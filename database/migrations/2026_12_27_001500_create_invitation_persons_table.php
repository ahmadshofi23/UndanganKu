<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitation_persons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->smallInteger('sort_order')->default(0);
            $table->string('full_name', 160);
            $table->string('nickname', 60);              // dipakai di cover & judul
            $table->string('title_prefix', 40)->nullable();
            $table->string('title_suffix', 60)->nullable();
            $table->string('child_order', 60)->nullable();
            $table->string('father_name', 160)->nullable();
            $table->string('mother_name', 160)->nullable();
            $table->string('instagram', 60)->nullable();
            $table->foreignId('photo_media_id')->nullable()
                ->constrained('invitation_media')->nullOnDelete();
            $table->text('bio')->nullable();
            $table->timestampsTz();

            $table->index(['invitation_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_persons');
    }
};
