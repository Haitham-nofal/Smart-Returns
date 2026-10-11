<?php

namespace App\Http\Resources;

use App\Models\SellerUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'chat_id' => $this->chat_id,

      'sender' => $this->whenLoaded('sender', function () {
    $sender = $this->sender;

    return [
        'id' => $sender->id,
        'type' => $sender instanceof SellerUser
            ? $sender->role
            : 'admin',
        'name' => $sender->name,
        'avatar_url' => $sender instanceof SellerUser
            ? $sender->avatar_url
            : null,
    ];
}),

            'type' => $this->type,
            'body' => $this->body,
            'read_at' => $this->read_at,
            'created_at' => $this->created_at,

            'attachments' => $this->whenLoaded(
                'attachments',
                fn () => $this->attachments->map(fn ($attachment) => [
                    'id' => $attachment->id,
                    'type' => $attachment->type,
                    'url' => Storage::disk('public')
                        ->url($attachment->path),
                    'mime_type' => $attachment->mime_type,
                    'size' => $attachment->size,
                ])
            ),
        ];
    }
}