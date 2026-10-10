<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ReturnRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_IN_TRANSIT = 'in_transit';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_REFUNDED = 'refunded';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'seller_id', 'policy_id', 'order_id', 'order_date', 'buyer_id', 'rma_no', 'status',
        'reason_code', 'reason_text', 'rejection_reason', 'buyer_notes', 'evidence',
        'sla_due_at',
    ];

    protected $casts = [
        'evidence'   => 'array',
        'sla_due_at' => 'datetime',
        'order_date' => 'datetime',
    ];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(ReturnPolicy::class, 'policy_id');
    }

    public function chat(): HasOne
{
    return $this->hasOne(Chat::class, 'ticket_id');
}
    public function items(): HasMany
    {
        return $this->hasMany(ReturnItem::class, 'return_id');
    }

    public function refund(): HasOne
    {
        return $this->hasOne(Refund::class, 'return_id');
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class, 'return_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'buyer_id');
    }

    public function statusEvents(): HasMany
    {
        return $this->hasMany(StatusEvent::class, 'entity_id')
            ->where('entity_type', 'return_request');
    }
}
