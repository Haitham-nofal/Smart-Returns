<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Refund extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_ESCALATED = 'escalated';

    public const METHOD_CARD = 'card';
    public const METHOD_WALLET = 'wallet';
    public const METHOD_BANK_TRANSFER = 'bank_transfer';
    public const METHOD_STORE_CREDIT = 'store_credit';

    protected $fillable = [
        'return_id',
        'seller_id',
        'order_id',
        'idempotency_key',
        'gateway_reference',
        'original_amount',
        'refund_amount',
        'method',
        'status',
        'reason',
        'failure_reason',
        'retries_count',
        'refunded_at',
    ];

    protected $casts = [
        'original_amount' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'refunded_at' => 'datetime',
        'retries_count' => 'integer',
    ];

    public function returnRequest(): BelongsTo
    {
        return $this->belongsTo(ReturnRequest::class, 'return_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function statusEvents(): HasMany
    {
        return $this->hasMany(StatusEvent::class, 'entity_id')
            ->where('entity_type', 'refund');
    }
}
