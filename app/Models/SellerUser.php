<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
 

class SellerUser extends Authenticatable implements JWTSubject
{
    use HasApiTokens, HasFactory, Notifiable;

    public const UPDATED_AT = null;

    protected $fillable = [
        'seller_id',
        'name',
        'email',
        'password',
        'avatar_url',
        'phone',
        'role',
        'two_factor_enabled',
        'two_factor_type',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'last_login_at',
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
    public function sentMessages(): MorphMany
{
    return $this->morphMany(Message::class, 'sender');
}

    public function otps(): HasMany
    {
        return $this->hasMany(Otp::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
    public function TwoFactorChallenges(): HasMany
    {
        return $this->hasMany(Two_factorModel::class);
    }

    public function createdTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class, 'created_by');
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }
    public function getJWTCustomClaims()
    {
        return [];
    }
    public function refreshTokens(): HasMany
    {
        return $this->hasMany(RefreshToken::class);
    }
    public function passwordResetTokens(): HasMany
    {
        return $this->hasMany(PasswordResetToken::class);
    }
    public function isOwner(): bool
{
    return $this->role === 'owner';
}
}
