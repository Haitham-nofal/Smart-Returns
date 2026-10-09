<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PasswordResetToken extends Model
{
    protected $table = 'seller_password_reset_tokens';
    public const UPDATED_AT = null;

    protected $fillable = [
        'seller_user_id',
        'token_hash',
        'expires_at',
        'used_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    public function sellerUser(): BelongsTo
    {
        return $this->belongsTo(SellerUser::class);
    }
}
