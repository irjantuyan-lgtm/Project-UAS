<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('Tb_produk', function (Blueprint $table) {
            $table->foreignId('waste_hub_id')
                ->nullable()
                ->after('kategori_id')
                ->constrained('waste_hubs')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('Tb_produk', function (Blueprint $table) {
            $table->dropForeign(['waste_hub_id']);
            $table->dropColumn('waste_hub_id');
        });
    }
};
