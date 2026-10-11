<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnItem extends Model
{
    use HasFactory;

    public const CREATED_AT = null;
    public const UPDATED_AT = null;

    protected $fillable = [
        'return_id', 'order_item_id', 'product_id', 'variant_id', 'product_name', 'product_image_url',
        'quantity', 'unit_price', 'inspection_result', 'restock_flag',
    ];

    protected $casts = ['unit_price' => 'decimal:2', 'restock_flag' => 'boolean'];

    public function returnRequest(): BelongsTo
    {
        return $this->belongsTo(ReturnRequest::class, 'return_id');
    }
}
