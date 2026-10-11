<?php

namespace App\Services\Support;

use App\Models\SupportAgent;
use App\Models\SupportTicket;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SupportTicketService
{
    /**
     * Get tickets.
     *
     * Owner can see all tickets.
     * Other users can see tickets from their own seller only.
     */
    public function getTickets(
        int $sellerId,
        array $filters = [],
        bool $isOwner = false
    ): LengthAwarePaginator {
        return SupportTicket::query()
            ->when(
                ! $isOwner,
                fn ($query) => $query->where(
                    'seller_id',
                    $sellerId
                )
            )
            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) => $query->where(
                    'status',
                    $status
                )
            )
            ->when(
                $filters['category'] ?? null,
                fn ($query, $category) => $query->where(
                    'category',
                    $category
                )
            )
            ->when(
                $filters['search'] ?? null,
                fn ($query, $search) => $query->where(
                    'subject',
                    'like',
                    "%{$search}%"
                )
            )
            ->with([
                'creator:id,name',
                'seller:id,name',
                'assignedAgent:id,name,email,avatar_url',
            ])
            ->withCount('messages')
            ->latest()
            ->paginate(
                perPage: (int) ($filters['per_page'] ?? 10)
            );
    }

    /**
     * Create a ticket for the authenticated seller.
     */
    public function createTicket(
        int $sellerId,
        int $createdBy,
        array $data
    ): SupportTicket {
        $ticket = SupportTicket::create([
            'seller_id' => $sellerId,
            'created_by' => $createdBy,
            'return_id' => $data['return_id'] ?? null,
            'category' => $data['category'],
            'subject' => $data['subject'],
            'description' => $data['description'] ?? null,
            'status' => 'open',
        ]);

        return $this->loadTicket($ticket);
    }

    /**
     * Get one ticket with authorization.
     */
    public function getTicket(
        SupportTicket $ticket,
        int $sellerId,
        bool $isOwner = false
    ): SupportTicket {
        abort_unless(
            $isOwner || (int) $ticket->seller_id === $sellerId,
            404
        );

        return $this->loadTicket($ticket);
    }

    /**
     * Update ordinary ticket fields.
     */
    public function updateTicket(
        SupportTicket $ticket,
        int $sellerId,
        array $data,
        bool $isOwner = false
    ): SupportTicket {
        $ticket = $this->getTicket(
            ticket: $ticket,
            sellerId: $sellerId,
            isOwner: $isOwner
        );

        $ticket->update($data);

        return $this->loadTicket($ticket->refresh());
    }

    /**
     * Delete a ticket after checking authorization.
     */
    public function deleteTicket(
        SupportTicket $ticket,
        int $sellerId,
        bool $isOwner = false
    ): void {
        $ticket = $this->getTicket(
            ticket: $ticket,
            sellerId: $sellerId,
            isOwner: $isOwner
        );

        $ticket->delete();
    }

    /**
     * Assign or unassign an agent.
     * Only Owner may perform this operation.
     */
    public function assignAgent(
        SupportTicket $ticket,
        int $sellerId,
        ?int $agentId,
        bool $isOwner
    ): SupportTicket {
        abort_unless($isOwner, 403);

        $ticket = $this->getTicket(
            ticket: $ticket,
            sellerId: $sellerId,
            isOwner: $isOwner
        );

        if ($agentId !== null) {
            $activeAgentExists = SupportAgent::query()
                ->whereKey($agentId)
                ->where('status', 'active')
                ->exists();

            abort_unless(
                $activeAgentExists,
                422,
                'The selected support agent is not active.'
            );
        }

        $ticket->update([
            'assigned_agent_id' => $agentId,
        ]);

        return $this->loadTicket($ticket->refresh());
    }

    /**
     * Update ticket status.
     * Only Owner may perform this operation.
     */
    public function updateTicketStatus(
        SupportTicket $ticket,
        int $sellerId,
        string $status,
        bool $isOwner
    ): SupportTicket {
        abort_unless($isOwner, 403);

        $ticket = $this->getTicket(
            ticket: $ticket,
            sellerId: $sellerId,
            isOwner: $isOwner
        );

        $ticket->update([
            'status' => $status,
        ]);

        return $this->loadTicket($ticket->refresh());
    }

    /**
     * Load relations returned by the API.
     */
    private function loadTicket(
        SupportTicket $ticket
    ): SupportTicket {
        return $ticket
            ->load([
                'creator:id,name',
                'seller:id,name',
                'assignedAgent:id,name,email,avatar_url',
            ])
            ->loadCount('messages');
    }
}