<?php

namespace App\Policies;

use App\Models\SellerUser;
use App\Models\SupportTicket;

class SupportTicketPolicy
{
    public function viewAny(SellerUser $user): bool
    {
        return $user->isOwner() || $user->seller_id !== null;
    }

    public function view(
        SellerUser $user,
        SupportTicket $ticket
    ): bool {
        return $user->isOwner()
            || (
                $user->seller_id !== null
                && (int) $ticket->seller_id === (int) $user->seller_id
            );
    }

    public function create(SellerUser $user): bool
    {
        return $user->seller_id !== null;
    }

    public function update(
        SellerUser $user,
        SupportTicket $ticket
    ): bool {
        return $this->view($user, $ticket);
    }

    public function delete(
        SellerUser $user,
        SupportTicket $ticket
    ): bool {
        return $this->view($user, $ticket);
    }

    public function assignAgent(
        SellerUser $user,
        SupportTicket $ticket
    ): bool {
        return $user->isOwner();
    }

    public function updateStatus(
        SellerUser $user,
        SupportTicket $ticket
    ): bool {
        return $user->isOwner();
    }

    public function close(
        SellerUser $user,
        SupportTicket $ticket
    ): bool {
        return $user->isOwner();
    }
}