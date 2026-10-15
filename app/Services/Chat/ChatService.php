<?php

namespace App\Services\Chat;

use App\Models\Chat;
use App\Models\SellerUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ChatService
{
    public function __construct(
        private readonly ChatAccessService $chatAccessService
    ) {
    }

    /**
     * Open or retrieve the chat for an accessible ticket.
     */
    public function openForTicket(
        SellerUser $actor,
        int|string $ticketId
    ): Chat {
        $ticket = $this->chatAccessService->findAccessibleTicket(
            $actor,
            $ticketId
        );

        return Chat::query()->firstOrCreate([
            'ticket_id' => $ticket->getKey(),
        ])->load('ticket');
    }

    /**
     * Retrieve paginated messages for an accessible chat.
     */
    public function listMessages(
        SellerUser $actor,
        int|string $chatId,
        int $perPage = 20
    ): LengthAwarePaginator {
        $chat = $this->chatAccessService->findAccessibleChat(
            $actor,
            $chatId
        );

        return $chat->messages()
            ->with(['sender', 'attachments'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * Mark messages from other participants as read.
     */
    public function markMessagesAsRead(
        SellerUser $actor,
        int|string $chatId
    ): int {
        $chat = $this->chatAccessService->findAccessibleChat(
            $actor,
            $chatId
        );

        $senderType = $actor->getMorphClass();

        return $chat->messages()
            ->whereNull('read_at')
            ->where(function ($query) use ($actor, $senderType) {
                $query
                    ->where('sender_type', '!=', $senderType)
                    ->orWhere('sender_id', '!=', $actor->getKey());
            })
            ->update([
                'read_at' => now(),
            ]);
    }
}