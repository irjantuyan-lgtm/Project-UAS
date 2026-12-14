<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reference_code', 50)->unique();
            $table->integer('points_redeemed');
            $table->decimal('amount_idr', 12, 2);
            $table->decimal('admin_fee', 10, 2)->default(0);
            $table->enum('method', ['ovo', 'gopay', 'dana', 'shopeepay', 'bank_transfer']);
            $table->string('account_number', 50);
            $table->string('account_name', 100);
            $table->enum('status', ['pending', 'processing', 'success', 'rejected'])->default('pending');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
    }
};
