<?php

namespace App\Http\Resources\Support;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupportTicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'seller_id' => $this->seller_id,

            'created_by' => $this->created_by,

            'assigned_agent_id' => $this->assigned_agent_id,

            'return_id' => $this->return_id,

            'category' => $this->category,

            'subject' => $this->subject,

           'description' => $this->description,

'attachments' => TicketAttachmentResource::collection(
    $this->whenLoaded('attachments')
),

            'status' => $this->status,

            'priority' => $this->priority,
            'type' => $this->type,

            'rating' => $this->rating,

            'messages_count' => $this->whenCounted('messages'),

            'seller' => $this->whenLoaded(
                'seller',
                fn () => $this->seller
                    ? [
                        'id' => $this->seller->id,
                        'name' => $this->seller->name,
                    ]
                    : null
            ),

            'creator' => $this->whenLoaded(
                'creator',
                fn () => $this->creator
                    ? [
                        'id' => $this->creator->id,
                        'name' => $this->creator->name,
                    ]
                    : null
            ),

            'assigned_to' => $this->whenLoaded(
                'assignedAgent',
                fn () => $this->assignedAgent
                    ? [
                        'id' => $this->assignedAgent->id,
                        'name' => $this->assignedAgent->name,
                        'email' => $this->assignedAgent->email,
                        'avatar_url' => $this->assignedAgent->avatar_url,
                    ]
                    : null
            ),

            'created_at' => $this->created_at?->toISOString(),

            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}