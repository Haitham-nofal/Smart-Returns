<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_id' => $this->ticket_id,
            'last_message' => $this->last_message,
            'last_message_at' => $this->last_message_at,
            'created_at' => $this->created_at,

            'ticket' => $this->whenLoaded('ticket', function () {
                return [
                    'id' => $this->ticket->id,
                    'subject' => $this->ticket->subject,
                    'category' => $this->ticket->category,
                    'status' => $this->ticket->status,
                    'return_id' => $this->ticket->return_id,
                ];
            }),
        ];
    }
}