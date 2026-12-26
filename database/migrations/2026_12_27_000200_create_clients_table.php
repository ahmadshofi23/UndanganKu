<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('phone', 20)->unique();   // dinormalkan ke format 62xxx
            $table->string('email', 190)->nullable();
            $table->string('instagram', 60)->nullable();
            $table->text('notes')->nullable();       // catatan internal admin
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
