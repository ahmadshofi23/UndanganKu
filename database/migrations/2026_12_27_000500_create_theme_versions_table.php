<?php

declare(strict_types=1);

use App\Enums\VersionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('theme_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('theme_id')->constrained()->cascadeOnDelete();
            $table->integer('version');
            $table->jsonb('config');       // token + daftar section (dokumen 07)
            $table->text('changelog')->nullable();
            $table->string('status', 20)->default(VersionStatus::Draft->value);
            $table->timestampTz('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->unique(['theme_id', 'version']);
            $table->index(['theme_id', 'status']);
        });

        DB::statement('CREATE INDEX theme_versions_config_gin ON theme_versions USING gin (config jsonb_path_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('theme_versions');
    }
};
