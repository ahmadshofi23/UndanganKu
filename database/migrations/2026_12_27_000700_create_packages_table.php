<?php

declare(strict_types=1);

use App\Enums\ThemeTier;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 100)->unique();
            $table->integer('price');                 // rupiah penuh, tanpa sen
            $table->smallInteger('duration_days');
            $table->integer('max_guests')->default(0);  // 0 = tak terbatas
            $table->smallInteger('max_photos')->default(10);
            $table->smallInteger('max_revisions')->default(2);
            $table->string('theme_tier', 20)->default(ThemeTier::Basic->value);
            $table->jsonb('features');
            $table->boolean('is_active')->default(true);
            $table->smallInteger('sort_order')->default(0);
            $table->timestampsTz();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
