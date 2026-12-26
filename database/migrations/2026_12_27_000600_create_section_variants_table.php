<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('section_variants', function (Blueprint $table) {
            $table->id();
            $table->string('section_key', 40);
            $table->string('variant_key', 60);
            $table->string('name', 80);
            $table->string('preview_image', 255)->nullable();
            $table->jsonb('supports');          // field & opsi yang didukung
            $table->jsonb('default_options');
            $table->smallInteger('min_photos')->default(0);
            $table->smallInteger('phase')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->unique(['section_key', 'variant_key']);
            $table->index(['section_key', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('section_variants');
    }
};
