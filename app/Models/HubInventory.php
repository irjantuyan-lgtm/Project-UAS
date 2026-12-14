<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HubInventory extends Model
{
    protected $fillable = [
        'waste_hub_id',
        'waste_category_id',
        'stock_weight_kg',
        'last_restocked_at',
    ];

    protected $casts = [
        'stock_weight_kg' => 'decimal:2',
        'last_restocked_at' => 'datetime',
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
