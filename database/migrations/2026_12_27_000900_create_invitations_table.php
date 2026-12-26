<?php

declare(strict_types=1);

use App\Enums\InvitationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            // order_id ditambahkan di migrasi terpisah (dokumen 03 §8)
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('event_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('theme_version_id')->constrained()->restrictOnDelete();
            $table->string('slug', 140);                 // selalu disimpan lowercase
            $table->string('title', 200);
            $table->string('status', 20)->default(InvitationStatus::Draft->value);
            $table->boolean('is_demo')->default(false);
            $table->timestampTz('published_at')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->jsonb('theme_overrides')->default(DB::raw("'{}'::jsonb"));
            $table->jsonb('settings')->default(DB::raw("'{}'::jsonb"));
            $table->string('og_image_path', 255)->nullable();
            $table->integer('view_count')->default(0);
            $table->integer('wishes_count')->default(0);   // denormalisasi (dokumen 11 §7)
            $table->softDeletesTz();
            $table->timestampsTz();

            $table->index(['status', 'expires_at']);
            $table->index('event_type_id');
        });

        // Slug unik case-insensitive (dokumen 04 §3)
        DB::statement('CREATE UNIQUE INDEX invitations_slug_lower_unique ON invitations (lower(slug))');

        // Pencarian undangan yang benar-benar tayang
        DB::statement(
            "CREATE INDEX invitations_live_idx ON invitations (lower(slug))
             WHERE status = 'published' AND deleted_at IS NULL"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
