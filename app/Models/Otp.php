<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Otp extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['seller_user_id', 'channel', 'identifier', 'code', 'action', 'expires_at', 'consumed_at','two_factor_challenge_id'];

    protected $hidden = ['code'];

    protected $casts = ['expires_at' => 'datetime', 'consumed_at' => 'datetime'];

    public function sellerUser(): BelongsTo
    {
        return $this->belongsTo(SellerUser::class);
    }
}
