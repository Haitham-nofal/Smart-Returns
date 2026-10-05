<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExchangeRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'seller_id', 'order_id', 'original_variant_id', 'requested_variant_id',
        'price_diff', 'stock_status', 'shipping_status', 'status', 'exchange_reason',
        'rejection_reason',
    ];

    protected $casts = ['price_diff' => 'decimal:2'];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function statusEvents(): HasMany
    {
        return $this->hasMany(StatusEvent::class, 'entity_id')
            ->where('entity_type', 'exchange_request');
    }
}
