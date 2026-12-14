<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverProfile extends Model
{
    protected $fillable = [
        'user_id',
        'waste_hub_id',
        'vehicle_type',
        'plate_number',
        'max_load_kg',
        'license_number',
        'is_online',
        'current_latitude',
        'current_longitude',
        'rating_avg',
    ];

    protected $casts = [
        'max_load_kg' => 'decimal:2',
        'is_online' => 'boolean',
        'current_latitude' => 'decimal:8',
        'current_longitude' => 'decimal:8',
        'rating_avg' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wasteHub(): BelongsTo
    {
        return $this->belongsTo(WasteHub::class);
    }
}
