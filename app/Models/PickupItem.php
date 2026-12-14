<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PickupItem extends Model
{
    protected $fillable = [
        'pickup_request_id',
        'waste_category_id',
        'estimated_weight',
        'actual_weight',
        'weighed_at',
        'received_weight',
        'receipt_note',
        'quality_grade',
        'subtotal_points',
        'subtotal_price',
    ];

    protected $casts = [
        'estimated_weight' => 'decimal:2',
        'actual_weight' => 'decimal:2',
        'weighed_at' => 'datetime',
        'received_weight' => 'decimal:2',
        'subtotal_points' => 'integer',
        'subtotal_price' => 'decimal:2',
    ];

    public function pickupRequest(): BelongsTo
    {
        return $this->belongsTo(PickupRequest::class);
    }

    public function wasteCategory(): BelongsTo
    {
        return $this->belongsTo(WasteCategory::class);
    }
}
