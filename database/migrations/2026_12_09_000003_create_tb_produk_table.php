<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('Tb_produk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_id')->constrained('Tb_kategori')->restrictOnDelete();
            $table->string('nama_produk', 100);
            $table->unsignedInteger('harga_per_kg');
            $table->decimal('stok_kg', 10, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('Tb_produk');
    }
};
