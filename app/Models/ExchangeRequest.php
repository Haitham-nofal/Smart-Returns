<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExchangeRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING   = 'pending';
    public const STATUS_APPROVED  = 'approved';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED  = 'rejected';

    public const STOCK_IN_STOCK     = 'in_stock';
    public const STOCK_OUT_OF_STOCK = 'out_of_stock';

    protected $fillable = [
        'seller_id',
        'exchange_number',
        'order_id',
        'buyer_id',
        'original_variant_id',
        'original_product_name',
        'requested_variant_id',
        'requested_product_name',
        'price_diff',
        'stock_status',
        'shipping_status',
        'status',
        'exchange_reason',
        'buyer_notes',
        'photos',
        'rejection_reason',
    ];

    protected $casts = [
        'price_diff' => 'decimal:2',
        'photos'     => 'array',
    ];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'buyer_id');
    }

    public function statusEvents(): HasMany
    {
        return $this->hasMany(StatusEvent::class, 'entity_id')
            ->where('entity_type', 'exchange_request');
    }
}
