<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pickup_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pickup_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('waste_category_id')->constrained()->restrictOnDelete();
            $table->decimal('estimated_weight', 8, 2)->default(0);
            $table->decimal('actual_weight', 8, 2)->default(0);
            $table->enum('quality_grade', ['clean', 'mixed', 'wet'])->default('clean');
            $table->integer('subtotal_points')->default(0);
            $table->decimal('subtotal_price', 12, 2)->default(0);
            $table->timestamps();

            $table->index(['pickup_request_id', 'waste_category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pickup_items');
    }
};
