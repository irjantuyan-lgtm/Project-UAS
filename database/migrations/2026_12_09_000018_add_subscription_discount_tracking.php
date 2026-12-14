<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->unsignedInteger('points_redeemed')->default(0)->after('amount');
        });

        Schema::table('point_transactions', function (Blueprint $table) {
            $table->foreignId('subscription_payment_id')
                ->nullable()
                ->after('withdrawal_id')
                ->constrained()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('point_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('subscription_payment_id');
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropColumn('points_redeemed');
        });
    }
};
