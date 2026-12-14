<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Withdrawal extends Model
{
    protected $fillable = [
        'user_id',
        'reference_code',
        'points_redeemed',
        'amount_idr',
        'admin_fee',
        'method',
        'account_number',
        'account_name',
        'status',
        'processed_at',
    ];

    protected $casts = [
        'points_redeemed' => 'integer',
        'amount_idr' => 'decimal:2',
        'admin_fee' => 'decimal:2',
        'processed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }
}
