<?php

namespace App\Services\Chat;

use App\Events\MessageSent;
use App\Models\Chat;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\ReturnRequest;
use App\Models\SellerUser;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ChatService
{
    public function openForTicket(
        User|SellerUser $actor,
        ReturnRequest $ticket
    ): Chat {
        $this->assertCanAccessTicket($actor, $ticket);

        return Chat::firstOrCreate([
            'ticket_id' => $ticket->id,
        ])->load('ticket');
    }

    public function listMessages(
        User|SellerUser $actor,
        Chat $chat,
        int $perPage = 20
    ): LengthAwarePaginator {
        $this->assertCanAccessChat($actor, $chat);

        return $chat->messages()
            ->with(['sender', 'attachments'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

public function sendMessage(
    User|SellerUser $actor,
    Chat $chat,
    array $data
): Message {
    $this->assertCanAccessChat($actor, $chat);

    $files = $data['attachments'] ?? [];

    $message = DB::transaction(function () use (
        $actor,
        $chat,
        $data,
        $files
    ) {
        $type = count($files) > 0
            ? $this->resolveMessageType($files[0])
            : 'text';

        $message = $actor->sentMessages()->create([
            'chat_id' => $chat->id,
            'type' => $type,
            'body' => $data['body'] ?? null,
        ]);

        foreach ($files as $file) {
            $path = $file->store(
                'chat-attachments',
                'public'
            );

            $fileType = $this->resolveMessageType($file);

            $attachmentType = match ($fileType) {
                'image' => 'image',
                'video' => 'video',
                'audio' => 'voice',
                'pdf' => 'pdf',
                default => 'file',
            };

            $message->attachments()->create([
                'type' => $attachmentType,
                'path' => $path,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);
        }

        $chat->update([
            'last_message' => $message->body
                ?: '[Attachment]',

            'last_message_at' => now(),
        ]);

        return $message->load([
            'sender',
            'attachments',
        ]);
    });

    // The database transaction has completed successfully.
    event(new MessageSent($message));

    return $message;
}

    public function markMessagesAsRead(
        User|SellerUser $actor,
        Chat $chat
    ): int {
        $this->assertCanAccessChat($actor, $chat);

        $senderType = $actor->getMorphClass();

        return $chat->messages()
            ->whereNull('read_at')
            ->where(function ($query) use ($actor, $senderType) {
                $query->where('sender_type', '!=', $senderType)
                    ->orWhere(function ($subQuery) use (
                        $actor,
                        $senderType
                    ) {
                        $subQuery
                            ->where('sender_type', $senderType)
                            ->where('sender_id', '!=', $actor->getKey());
                    });
            })
            ->update(['read_at' => now()]);
    }

    private function assertCanAccessTicket(
        User|SellerUser $actor,
        ReturnRequest $ticket
    ): void {
        if ($actor instanceof SellerUser) {
            abort_unless(
                (int) $ticket->seller_id === (int) $actor->seller_id,
                403,
                'You cannot access this ticket.'
            );

            return;
        }

        // User represents the Admin in this project's current setup.
        abort_unless(
            $actor instanceof User,
            403,
            'You are not allowed to access this chat.'
        );
    }

    private function assertCanAccessChat(
        User|SellerUser $actor,
        Chat $chat
    ): void {
        $chat->loadMissing('ticket');

        $this->assertCanAccessTicket($actor, $chat->ticket);
    }

    private function resolveMessageType(UploadedFile $file): string
    {
        $mime = $file->getMimeType() ?? '';

        if (str_starts_with($mime, 'image/')) {
            return 'image';
        }

        if (str_starts_with($mime, 'video/')) {
            return 'video';
        }

        if (str_starts_with($mime, 'audio/')) {
            return 'audio';
        }

        if (
            strtolower($file->getClientOriginalExtension()) === 'pdf'
        ) {
            return 'pdf';
        }

        return 'file';
    }
}