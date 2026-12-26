<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitation_gifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('provider', 60)->nullable();       // BCA, Mandiri, GoPay
            $table->string('account_number', 60)->nullable();
            $table->string('account_name', 120)->nullable();
            $table->foreignId('qr_media_id')->nullable()
                ->constrained('invitation_media')->nullOnDelete();
            $table->text('address')->nullable();
            $table->string('note', 200)->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->timestampsTz();

            $table->index(['invitation_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_gifts');
    }
};
