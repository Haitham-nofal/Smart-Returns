<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
       return [
            'id'         => $this->id,
            'title'      => $this->title,
            'body'       => $this->body,
            'event_type' => $this->event_type,
            'action_url' => $this->action_url,
            'is_read'    => !is_null($this->read_at),
            'read_at'    => $this->read_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'time_ago'   => $this->created_at?->diffForHumans(),
        ];
    }
}
