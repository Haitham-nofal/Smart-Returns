<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceToken extends Model
{
    use HasFactory;

    protected $fillable = [
        'seller_user_id',
        'token',
        'device_type',
    ];

    public function sellerUser(): BelongsTo
    {
        return $this->belongsTo(SellerUser::class);
    }
}
