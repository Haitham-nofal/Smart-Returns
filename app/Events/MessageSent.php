<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Message $message
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel(
                'chat.' . $this->message->chat_id
            ),
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        $message = $this->message->loadMissing([
            'sender',
            'attachments',
        ]);

        return [
            'id' => $message->id,

            'chat_id' => $message->chat_id,

            'sender' => [
                'id' => $message->sender?->id,
                'type' => $message->sender instanceof \App\Models\SellerUser
                    ? $message->sender->role
                    : 'admin',
                'name' => $message->sender?->name,
            ],

            'type' => $message->type,

            'body' => $message->body,

            'attachments' => $message->attachments
                ->map(fn($attachment) => [
                    'id' => $attachment->id,
                    'type' => $attachment->type,

                    'url' => Storage::disk('public')
                        ->url($attachment->path),

                    'mime_type' => $attachment->mime_type,
                    'size' => $attachment->size,
                ])
                ->values()
                ->all(),

            'created_at' => $message->created_at
                ?->toISOString(),
        ];
    }
}
