<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class B2bSale extends Model
{
    protected $fillable = [
        'sale_code',
        'waste_hub_id',
        'waste_category_id',
        'buyer_company',
        'weight_kg',
        'unit_price',
        'total_revenue',
        'status',
        'sold_at',
    ];

    protected $casts = [
        'weight_kg' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'total_revenue' => 'decimal:2',
        'sold_at' => 'date',
    ];

    public function wasteHub(): BelongsTo
    {
        return $this->belongsTo(WasteHub::class);
    }

    public function wasteCategory(): BelongsTo
    {
        return $this->belongsTo(WasteCategory::class);
    }
}
