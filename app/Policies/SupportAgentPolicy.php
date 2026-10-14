<?php

namespace App\Policies;

use App\Models\SellerUser;

class SupportAgentPolicy
{
    /**
     * Only the owner can view support agents.
     */
    public function viewAny(SellerUser $user): bool
    {
        return $user->isOwner();
    }
}