<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportAgent extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'avatar_url',
        'status',
    ];

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(
            SupportTicket::class,
            'assigned_agent_id'
        );
    }
}