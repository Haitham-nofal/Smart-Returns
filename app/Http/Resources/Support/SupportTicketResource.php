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

            'category' => $this->category,

            'subject' => $this->subject,

            'status' => $this->status,

            'rating' => $this->rating,

            'return_id' => $this->return_id,

            'messages_count' => $this->whenCounted('messages'),

            'creator' => $this->whenLoaded(
                'creator',
                fn () => [
                    'id' => $this->creator->id,
                    'name' => $this->creator->name,
                ]
            ),

            'created_at' => $this->created_at?->toISOString(),

            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}