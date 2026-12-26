<?php

declare(strict_types=1);

use App\Enums\ThemeStatus;
use App\Enums\ThemeTier;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('themes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('category', 40);                 // floral, minimalis, islami, rustic, luxury
            $table->jsonb('event_type_keys');                // ["wedding","khitanan"]
            $table->string('thumbnail_path', 255)->nullable();
            $table->string('tier', 20)->default(ThemeTier::Basic->value);
            $table->string('status', 20)->default(ThemeStatus::Draft->value);
            $table->string('demo_slug', 140)->nullable()->unique();
            $table->smallInteger('sort_order')->default(0);
            $table->integer('usage_count')->default(0);      // denormalisasi untuk "tema terlaris"
            $table->timestampsTz();

            $table->index(['status', 'sort_order']);
        });

        // Filter katalog per jenis acara (dokumen 03 §3)
        DB::statement('CREATE INDEX themes_event_types_gin ON themes USING gin (event_type_keys)');
    }

    public function down(): void
    {
        Schema::dropIfExists('themes');
    }
};
