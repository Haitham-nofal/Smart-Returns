<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StatusEvent extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'entity_type', 'entity_id', 'from_status', 'to_status', 'actor_type',
        'actor_id', 'comment',
    ];
}
