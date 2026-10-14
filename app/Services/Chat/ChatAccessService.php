<?php

namespace App\Services\Chat;

use App\Models\Chat;
use App\Models\SellerUser;
use App\Models\SupportTicket;

class ChatAccessService
{
    public function findAccessibleTicket(
        SellerUser $actor,
        int|string $ticketId
    ): SupportTicket {
        $ticket = SupportTicket::query()->findOrFail($ticketId);

        $this->assertCanAccessTicket($actor, $ticket);

        return $ticket;
    }

    public function findAccessibleChat(
        SellerUser $actor,
        int|string $chatId
    ): Chat {
        $chat = Chat::query()
            ->with('ticket')
            ->findOrFail($chatId);

        $ticket = $chat->ticket;

        abort_unless(
            $ticket instanceof SupportTicket,
            404,
            'Ticket not found.'
        );

        $this->assertCanAccessTicket($actor, $ticket);

        return $chat;
    }

    private function assertCanAccessTicket(
        SellerUser $actor,
        SupportTicket $ticket
    ): void {
        if ($actor->isOwner()) {
            return;
        }

        abort_unless(
            $actor->seller_id !== null
                && (int) $actor->seller_id === (int) $ticket->seller_id,
            404,
            'Ticket not found.'
        );
    }
}