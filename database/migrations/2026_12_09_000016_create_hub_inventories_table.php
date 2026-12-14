<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hub_inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('waste_hub_id')->constrained()->restrictOnDelete();
            $table->foreignId('waste_category_id')->constrained()->restrictOnDelete();
            $table->decimal('stock_weight_kg', 12, 2)->default(0);
            $table->timestamp('last_restocked_at')->nullable();
            $table->timestamps();

            $table->unique(['waste_hub_id', 'waste_category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hub_inventories');
    }
};
