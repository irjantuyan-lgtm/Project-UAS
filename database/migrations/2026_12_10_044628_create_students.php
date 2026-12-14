<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('create_students', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('nim')->unique();
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('Tempat_lahir')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
