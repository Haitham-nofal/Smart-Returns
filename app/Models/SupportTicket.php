<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SupportTicket extends Model
{
    use HasFactory;

   protected $fillable = [
        'seller_id',
        'assigned_agent_id',
        'created_by',
        'return_id',
        'category',
        'subject',
        'description',
        'status',
        'rating',
        'type',
    'priority',
    ];
    protected $casts = ['rating' => 'integer'];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function assignedAgent(): BelongsTo
{
    return $this->belongsTo(
        SupportAgent::class,
        'assigned_agent_id'
    );
}
    public function creator(): BelongsTo
    {
        return $this->belongsTo(SellerUser::class, 'created_by');
    }

    public function returnRequest(): BelongsTo
    {
        return $this->belongsTo(ReturnRequest::class, 'return_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class, 'ticket_id');
    }
    public function chat(): HasOne
{
    return $this->hasOne(Chat::class, 'ticket_id');
}

    public function attachments(): HasMany
    {
        return $this->hasMany(
            TicketAttachment::class,
            'ticket_id'
        );
    }
}
