<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WasteCategory extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'buy_price_per_kg',
        'sell_price_per_kg',
        'points_per_kg',
        'icon_url',
        'is_active',
    ];

    protected $casts = [
        'buy_price_per_kg' => 'decimal:2',
        'sell_price_per_kg' => 'decimal:2',
        'points_per_kg' => 'integer',
        'is_active' => 'boolean',
    ];

    public function pickupItems(): HasMany
    {
        return $this->hasMany(PickupItem::class);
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
