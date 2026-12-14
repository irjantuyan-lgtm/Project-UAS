<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PickupRequest extends Model
{
    protected $fillable = [
        'order_code',
        'customer_id',
        'driver_id',
        'waste_hub_id',
        'user_address_id',
        'pickup_address',
        'latitude',
        'longitude',
        'scheduled_at',
        'status',
        'deposit_status',
        'photo_proof',
        'total_weight',
        'total_points',
        'total_price',
        'completed_at',
        'submitted_to_hub_at',
        'hub_received_at',
        'hub_received_by',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'scheduled_at' => 'datetime',
        'total_weight' => 'decimal:2',
        'total_points' => 'integer',
        'total_price' => 'decimal:2',
        'completed_at' => 'datetime',
        'submitted_to_hub_at' => 'datetime',
        'hub_received_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function hubReceiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hub_received_by');
    }

    public function wasteHub(): BelongsTo
    {
        return $this->belongsTo(WasteHub::class);
    }

    public function userAddress(): BelongsTo
    {
        return $this->belongsTo(UserAddress::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PickupItem::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }
}
