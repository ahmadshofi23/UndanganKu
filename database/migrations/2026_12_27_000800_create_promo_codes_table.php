<?php

declare(strict_types=1);

use App\Enums\PromoType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();      // disimpan uppercase
            $table->string('type', 10)->default(PromoType::Percent->value);
            $table->integer('value');                   // persen 1-100 atau rupiah
            $table->integer('quota')->nullable();        // null = tak terbatas
            $table->integer('used_count')->default(0);
            $table->timestampTz('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_codes');
    }
};
