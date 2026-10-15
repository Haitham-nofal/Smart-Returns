<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'id',
        'name',
        'email',
        'phone',
        'avatar_url',
    ];

    /**
     * Get the return requests associated with this customer.
     */
    public function returnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class, 'buyer_id');
    }
}
