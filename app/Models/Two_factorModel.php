<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Two_factorModel extends Model
{
    protected $table = 'two_factor_challenges';

    protected $fillable = [
        'seller_user_id',
        'token_hash',
        'expires_at',
        'verified_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function sellerUser(): BelongsTo
    {
        return $this->belongsTo(SellerUser::class);
    }
}


