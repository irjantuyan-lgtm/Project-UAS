<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pickup_requests', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 30)->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('waste_hub_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_address_id')->constrained()->restrictOnDelete();
            $table->text('pickup_address');
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->dateTime('scheduled_at');
            $table->enum('status', ['pending', 'assigned', 'on_the_way', 'weighing', 'completed', 'cancelled'])->default('pending');
            $table->string('photo_proof')->nullable();
            $table->decimal('total_weight', 8, 2)->default(0);
            $table->integer('total_points')->default(0);
            $table->decimal('total_price', 12, 2)->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pickup_requests');
    }
};
