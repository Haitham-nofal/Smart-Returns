<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['seller_user_id', 'title', 'body', 'event_type', 'action_url', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    public function sellerUser(): BelongsTo
    {
        return $this->belongsTo(SellerUser::class);
    }
}
