<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('waste_hubs', function (Blueprint $table) {
            $table->decimal('service_radius_km', 6, 2)->default(25)->after('capacity_kg');
        });
    }

    public function down(): void
    {
        Schema::table('waste_hubs', function (Blueprint $table) {
            $table->dropColumn('service_radius_km');
        });
    }
};
