<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReturnPolicy extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'seller_id', 'version', 'return_days', 'refund_days', 'conditions',
        'shipping_payer_rule', 'exchange_allowed', 'policy_text_ar', 'policy_text_en',
        'effective_from',
        'return_policy_file_url',
        'return_period_file_url',
        'conditions_file_url',
        'shipping_policy_file_url',
        'refund_policy_file_url',
        'exchange_policy_file_url',
    ];

    protected $casts = ['conditions' => 'array', 'exchange_allowed' => 'boolean', 'effective_from' => 'datetime'];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class, 'policy_id');
    }
}
