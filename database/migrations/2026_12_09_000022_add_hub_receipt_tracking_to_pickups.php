<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pickup_requests', function (Blueprint $table) {
            $table->enum('deposit_status', ['pending', 'submitted', 'received'])->default('pending')->after('status');
            $table->timestamp('submitted_to_hub_at')->nullable()->after('completed_at');
            $table->timestamp('hub_received_at')->nullable()->after('submitted_to_hub_at');
            $table->foreignId('hub_received_by')->nullable()->constrained('users')->nullOnDelete()->after('hub_received_at');
        });

        Schema::table('pickup_items', function (Blueprint $table) {
            $table->timestamp('weighed_at')->nullable()->after('actual_weight');
            $table->decimal('received_weight', 8, 2)->nullable()->after('weighed_at');
            $table->text('receipt_note')->nullable()->after('received_weight');
        });

        DB::table('pickup_requests')
            ->where('status', 'completed')
            ->update([
                'deposit_status' => 'received',
                'hub_received_at' => DB::raw('completed_at'),
            ]);

        DB::table('pickup_items')
            ->whereIn(
                'pickup_request_id',
                DB::table('pickup_requests')->where('status', 'completed')->select('id'),
            )
            ->update(['received_weight' => DB::raw('actual_weight')]);
    }

    public function down(): void
    {
        Schema::table('pickup_items', function (Blueprint $table) {
            $table->dropColumn(['weighed_at', 'received_weight', 'receipt_note']);
        });

        Schema::table('pickup_requests', function (Blueprint $table) {
            $table->dropForeign(['hub_received_by']);
            $table->dropColumn(['deposit_status', 'submitted_to_hub_at', 'hub_received_at', 'hub_received_by']);
        });
    }
};
