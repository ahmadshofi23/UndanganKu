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
        Schema::create('guests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()
                ->constrained('guest_categories')->nullOnDelete();
            $table->string('name', 160);
            $table->string('token', 24)->unique();       // base62 10 karakter
            $table->string('phone', 20)->nullable();
            $table->smallInteger('quota')->default(1);
            $table->string('table_number', 20)->nullable();
            $table->boolean('is_vip')->default(false);
            $table->string('note', 200)->nullable();
            $table->timestampTz('opened_at')->nullable();
            $table->timestampTz('last_opened_at')->nullable();
            $table->integer('opened_count')->default(0);
            $table->timestampTz('wa_sent_at')->nullable();
            $table->timestampsTz();

            $table->index(['invitation_id', 'name']);
            $table->index(['invitation_id', 'category_id']);
        });

        // Filter "belum membuka" di manajemen tamu
        DB::statement(
            'CREATE INDEX guests_unopened_idx ON guests (invitation_id)
             WHERE opened_at IS NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('guests');
    }
};
