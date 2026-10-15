<?php

namespace App\Services\Support;

use App\Models\SupportAgent;
use App\Models\SupportTicket;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class SupportTicketService
{
    public function getTickets(
        int $sellerId,
        array $filters = [],
        bool $isOwner = false
    ): LengthAwarePaginator {
        return SupportTicket::query()
            ->when(
                ! $isOwner,
                fn($query) => $query->where('seller_id', $sellerId)
            )
            ->when(
                $filters['status'] ?? null,
                fn($query, $status) => $query->where('status', $status)
            )
            ->when(
                $filters['category'] ?? null,
                fn($query, $category) => $query->where('category', $category)
            )
            ->when(
                $filters['search'] ?? null,
                fn($query, $search) => $query->where(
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





    
public function updateTicketDetails(
    SupportTicket $ticket,
    array $data
): SupportTicket {
    $ticket->fill($data);
    $ticket->save();

    return $ticket->refresh();
}


    /**
     * Get attachments belonging to a support ticket.
     */
    public function getAttachments(
        SupportTicket $ticket
    ): Collection {
        return $ticket->attachments()
            ->latest('id')
            ->get();
    }
    public function createTicket(
        int $sellerId,
        int $createdBy,
        array $data,
        array $attachments = []
    ): SupportTicket {
        $storedPaths = [];

        try {
            return DB::transaction(function () use (
                $sellerId,
                $createdBy,
                $data,
                $attachments,
                &$storedPaths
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

                foreach ($attachments as $file) {
                    if (! $file instanceof UploadedFile) {
                        continue;
                    }

                    $path = $file->store(
                        "ticket-attachments/{$ticket->id}",
                        'public'
                    );

                    if (! is_string($path)) {
                        throw new RuntimeException(
                            'Failed to store ticket attachment.'
                        );
                    }

                    $storedPaths[] = $path;

                    $mimeType = $file->getMimeType()
                        ?: $file->getClientMimeType()
                        ?: 'application/octet-stream';

                    $originalName = basename(
                        str_replace(
                            '\\',
                            '/',
                            $file->getClientOriginalName()
                        )
                    );

                    $ticket->attachments()->create([
                        'file_name' => mb_substr($originalName, 0, 255),
                        'type' => $this->resolveAttachmentType($mimeType),
                        'path' => $path,
                        'mime_type' => $mimeType,
                        'size' => (int) $file->getSize(),
                    ]);
                }

                return $this->loadTicket($ticket);
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('public')->delete($storedPaths);
            }

            throw $exception;
        }
    }

    public function getTicket(
        SupportTicket $ticket
    ): SupportTicket {
        return $this->loadTicket($ticket);
    }

    public function updateTicket(
        SupportTicket $ticket,
        array $data
    ): SupportTicket {
        $ticket->update($data);

        return $this->loadTicket($ticket->refresh());
    }

    public function deleteTicket(
        SupportTicket $ticket
    ): void {
        $storedPaths = $ticket->attachments()
            ->pluck('path')
            ->all();

        DB::transaction(function () use ($ticket): void {
            $ticket->delete();
        });

        if ($storedPaths !== []) {
            Storage::disk('public')->delete($storedPaths);
        }
    }

    public function assignAgent(
        SupportTicket $ticket,
        ?int $agentId
    ): SupportTicket {
        if ($agentId !== null) {
            $this->ensureActiveAgent($agentId);
        }

        $ticket->update([
            'assigned_agent_id' => $agentId,
        ]);

        return $this->loadTicket($ticket->refresh());
    }

    public function updateTicketStatus(
        SupportTicket $ticket,
        string $status
    ): SupportTicket {
        $ticket->update([
            'status' => $status,
        ]);

        return $this->loadTicket($ticket->refresh());
    }

    public function closeTicket(
        SupportTicket $ticket
    ): SupportTicket {
        return $this->updateTicketStatus(
            ticket: $ticket,
            status: 'closed'
        );
    }

    private function ensureActiveAgent(int $agentId): void
    {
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

    private function resolveAttachmentType(string $mimeType): string
    {
        return match (true) {
            str_starts_with($mimeType, 'image/') => 'image',
            str_starts_with($mimeType, 'video/') => 'video',
            str_starts_with($mimeType, 'audio/') => 'audio',
            default => 'document',
        };
    }

    private function loadTicket(
        SupportTicket $ticket
    ): SupportTicket {
        return $ticket
            ->load([
                'creator:id,name',
                'seller:id,name',
                'assignedAgent:id,name,email,avatar_url',
                'attachments',
            ])
            ->loadCount('messages');
    }
}
