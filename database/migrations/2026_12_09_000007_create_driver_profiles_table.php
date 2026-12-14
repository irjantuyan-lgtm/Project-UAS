<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('waste_hub_id')->constrained()->restrictOnDelete();
            $table->enum('vehicle_type', ['motor_roda_tiga', 'pickup', 'truk_ringan']);
            $table->string('plate_number', 20)->unique();
            $table->decimal('max_load_kg', 8, 2)->default(200);
            $table->string('license_number', 50);
            $table->boolean('is_online')->default(false);
            $table->decimal('current_latitude', 10, 8)->nullable();
            $table->decimal('current_longitude', 11, 8)->nullable();
            $table->decimal('rating_avg', 3, 2)->default(5.00);
            $table->timestamps();

            $table->index(['waste_hub_id', 'is_online']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_profiles');
    }
};
