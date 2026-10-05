<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketMessage extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['ticket_id', 'sender_type', 'sender_id', 'message', 'attachments'];

    protected $casts = ['attachments' => 'array'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'ticket_id');
    }
}
