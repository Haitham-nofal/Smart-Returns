<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\SellerUser;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactMessage extends Model
{
    protected $fillable = [
        'seller_user_id',
        'category',
        'subject',
        'message',
    ];

    public function sellerUser(): BelongsTo
    {
        return $this->belongsTo(SellerUser::class);
    }
}
