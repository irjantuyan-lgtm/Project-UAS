<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WasteHub extends Model
{
    protected $fillable = [
        'manager_id',
        'name',
        'code',
        'address',
        'latitude',
        'longitude',
        'phone',
        'capacity_kg',
        'service_radius_km',
        'is_active',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'capacity_kg' => 'decimal:2',
        'service_radius_km' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function driverProfiles(): HasMany
    {
        return $this->hasMany(DriverProfile::class);
    }

    public function pickupRequests(): HasMany
    {
        return $this->hasMany(PickupRequest::class);
    }

    public function inventories(): HasMany
    {
        return $this->hasMany(HubInventory::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(B2bSale::class);
    }
}
