<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class SellerUser extends Authenticatable
{
    use HasFactory, Notifiable;

    public const UPDATED_AT = null;

    protected $fillable = [
        'seller_id', 'name', 'email', 'password', 'avatar_url', 'role',
        'two_factor_enabled', 'two_factor_type', 'two_factor_secret',
        'two_factor_recovery_codes', 'last_login_at',
    ];

    protected $hidden = ['password', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected $casts = [
        'two_factor_enabled' => 'boolean',
        'two_factor_recovery_codes' => 'array',
        'last_login_at' => 'datetime',
    ];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function otps(): HasMany
    {
        return $this->hasMany(Otp::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function createdTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class, 'created_by');
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }
}
