<?php

namespace App\Services\Support;

use App\Models\SupportTicket;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SupportTicketService
{
    public function getTickets(
        int $sellerId,
        array $filters = []
    ): LengthAwarePaginator {
        return SupportTicket::query()
            ->where('seller_id', $sellerId)

            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) => $query->where('status', $status)
            )

            ->when(
                $filters['category'] ?? null,
                fn ($query, $category) => $query->where('category', $category)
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
            ])

            ->withCount('messages')

            ->latest()

            ->paginate(
                perPage: $filters['per_page'] ?? 10
            );
    }

    public function createTicket(
        int $sellerId,
        int $createdBy,
        array $data
    ): SupportTicket {
        return SupportTicket::create([
            'seller_id' => $sellerId,
            'created_by' => $createdBy,
            'return_id' => $data['return_id'] ?? null,
            'category' => $data['category'],
            'subject' => $data['subject'],
            'status' => 'open',
        ]);
    }

    public function getTicket(
        SupportTicket $ticket,
        int $sellerId
    ): SupportTicket {
        abort_unless(
            $ticket->seller_id === $sellerId,
            404
        );

        return $ticket
            ->load([
                'creator:id,name',
            ])
            ->loadCount('messages');
    }

    public function updateTicket(
        SupportTicket $ticket,
        int $sellerId,
        array $data
    ): SupportTicket {
        $ticket = $this->getTicket(
            ticket: $ticket,
            sellerId: $sellerId
        );

        $ticket->update($data);

        return $ticket
            ->refresh()
            ->load([
                'creator:id,name',
            ])
            ->loadCount('messages');
    }

    public function deleteTicket(
        SupportTicket $ticket,
        int $sellerId
    ): void {
        $ticket = $this->getTicket(
            ticket: $ticket,
            sellerId: $sellerId
        );

        $ticket->delete();
    }
}