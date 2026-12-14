<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('b2b_sales', function (Blueprint $table) {
            $table->id();
            $table->string('sale_code', 30)->unique();
            $table->foreignId('waste_hub_id')->constrained()->restrictOnDelete();
            $table->foreignId('waste_category_id')->constrained()->restrictOnDelete();
            $table->string('buyer_company', 150);
            $table->decimal('weight_kg', 10, 2);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('total_revenue', 14, 2);
            $table->enum('status', ['scheduled', 'shipped', 'paid', 'cancelled'])->default('scheduled');
            $table->date('sold_at');
            $table->timestamps();

            $table->index(['waste_hub_id', 'sold_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('b2b_sales');
    }
};
