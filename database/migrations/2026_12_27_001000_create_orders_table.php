<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();     // UK-XXXXX
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('package_id')->constrained()->restrictOnDelete();
            $table->foreignId('theme_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('invitation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('promo_code_id')->nullable()->constrained()->nullOnDelete();

            $table->string('requested_slug', 140)->nullable();
            $table->timestampTz('slug_reserved_until')->nullable();

            $table->integer('amount');                 // harga paket saat pemesanan
            $table->integer('discount')->default(0);
            $table->integer('total');

            $table->string('status', 24)->default(OrderStatus::Inquiry->value);
            $table->date('event_date')->nullable();
            $table->string('source', 20)->default('web');
            $table->smallInteger('revisions_used')->default(0);
            $table->text('admin_notes')->nullable();
            $table->text('cancelled_reason')->nullable();
            $table->timestampsTz();

            // Papan kanban & urutan prioritas kerja
            $table->index(['status', 'event_date']);
            $table->index('client_id');
        });

        // Pesanan yang masih berjalan, diurutkan berdasarkan tanggal acara
        DB::statement(
            "CREATE INDEX orders_active_idx ON orders (event_date)
             WHERE status NOT IN ('archived','cancelled','expired')"
        );

        // Slug yang sedang dicadangkan, untuk cek ketersediaan
        DB::statement(
            'CREATE INDEX orders_slug_reservation_idx ON orders (lower(requested_slug), slug_reserved_until)
             WHERE requested_slug IS NOT NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
