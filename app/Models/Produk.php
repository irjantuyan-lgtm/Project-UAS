<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Produk extends Model
{
    protected $table = 'Tb_produk';

    protected $fillable = ['kategori_id', 'waste_hub_id', 'nama_produk', 'harga_per_kg', 'stok_kg'];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function wasteHub(): BelongsTo
    {
        return $this->belongsTo(WasteHub::class);
    }
}
