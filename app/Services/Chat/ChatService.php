<?php

namespace App\Services\Chat;

use Illuminate\Validation\ValidationException;
use App\Events\MessageUpdated;
use App\Events\MessageDeleted;
use App\Events\MessageSent;
use App\Models\Chat;
use App\Models\Message;
use App\Models\SellerUser;
use App\Models\SupportTicket;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ChatService
{
    /**
     * Open or retrieve the chat for an accessible ticket.
     */
    public function openForTicket(
        SellerUser $actor,
        int|string $ticketId
    ): Chat {
        $ticket = $this->findTicketOrFail($ticketId);

        $this->assertCanAccessTicket($actor, $ticket);

        return Chat::query()->firstOrCreate([
            'ticket_id' => $ticket->getKey(),
        ])->load('ticket');
    }

    /**
     * Retrieve paginated messages for an accessible chat.
     */
    public function listMessages(
        SellerUser $actor,
        int|string $chatId,
        int $perPage = 20
    ): LengthAwarePaginator {
        $chat = $this->findChatOrFail($chatId);

        $this->assertCanAccessChat($actor, $chat);

        return $chat->messages()
            ->with(['sender', 'attachments'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * Send a message and its attachments.
     */
    public function sendMessage(
        SellerUser $actor,
        int|string $chatId,
        array $data
    ): Message {
        $chat = $this->findChatOrFail($chatId);

        $this->assertCanAccessChat($actor, $chat);

        $files = $data['attachments'] ?? [];
        $storedPaths = [];

        try {
            $message = DB::transaction(function () use (
                $actor,
                $chat,
                $data,
                $files,
                &$storedPaths
            ): Message {
                $type = $files !== []
                    ? $this->resolveMessageType($files[0])
                    : 'text';

                $message = $actor->sentMessages()->create([
                    'chat_id' => $chat->getKey(),
                    'type' => $type,
                    'body' => $data['body'] ?? null,
                ]);

                foreach ($files as $file) {
                    $path = $file->store(
                        'chat-attachments',
                        'public'
                    );

                    if (! is_string($path) || $path === '') {
                        throw new RuntimeException(
                            'Failed to store message attachment.'
                        );
                    }

                    $storedPaths[] = $path;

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
        } catch (Throwable $exception) {
            /*
             * A database rollback does not automatically delete
             * files that were already saved to the public disk.
             */
            if ($storedPaths !== []) {
                try {
                    Storage::disk('public')->delete($storedPaths);
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            throw $exception;
        }

        // The database transaction completed successfully.
        event(new MessageSent($message));

        return $message;
    }

    /**
     * Mark messages from other participants as read.
     */
    public function markMessagesAsRead(
        SellerUser $actor,
        int|string $chatId
    ): int {
        $chat = $this->findChatOrFail($chatId);

        $this->assertCanAccessChat($actor, $chat);

        $senderType = $actor->getMorphClass();

        return $chat->messages()
            ->whereNull('read_at')
            ->where(function ($query) use ($actor, $senderType) {
                $query
                    ->where('sender_type', '!=', $senderType)
                    ->orWhere(function ($subQuery) use (
                        $actor,
                        $senderType
                    ) {
                        $subQuery
                            ->where('sender_type', $senderType)
                            ->where(
                                'sender_id',
                                '!=',
                                $actor->getKey()
                            );
                    });
            })
            ->update([
                'read_at' => now(),
            ]);
    }

    /**
     * Find a ticket or let Laravel return a 404 exception.
     */
    private function findTicketOrFail(
        int|string $ticketId
    ): SupportTicket {
        return SupportTicket::query()->findOrFail($ticketId);
    }

    /**
     * Find a chat and load its ticket.
     */
    private function findChatOrFail(
        int|string $chatId
    ): Chat {
        return Chat::query()
            ->with('ticket')
            ->findOrFail($chatId);
    }

    /**
     * Authorize access to a ticket.
     */
    private function assertCanAccessTicket(
        SellerUser $actor,
        SupportTicket $ticket
    ): void {
        if ($actor->isOwner()) {
            return;
        }

        abort_unless(
            $actor->seller_id !== null
                && (int) $actor->seller_id === (int) $ticket->seller_id,
            404,
            'Ticket not found.'
        );
    }

    /**
     * Authorize access to a chat through its ticket.
     */
    private function assertCanAccessChat(
        SellerUser $actor,
        Chat $chat
    ): void {
        $ticket = $chat->ticket;

        abort_unless(
            $ticket instanceof SupportTicket,
            404,
            'Ticket not found.'
        );

        $this->assertCanAccessTicket($actor, $ticket);
    }

    /**
     * Determine the message type from an uploaded file.
     */
    private function resolveMessageType(
        UploadedFile $file
    ): string {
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

    public function updateMessage(
    SellerUser $actor,
    int|string $chatId,
    int|string $messageId,
    array $data
): Message {
    $chat = $this->findChatOrFail($chatId);

    // The actor must be allowed to access this chat.
    $this->assertCanAccessChat($actor, $chat);

    // The message must belong to this chat.
    $message = $chat->messages()->findOrFail($messageId);

    // Only the original sender can edit the message.
    $this->assertCanModifyMessage($actor, $message);

    // Do not turn an attachment-only message into a text message.
    if (blank($message->body)) {
        throw ValidationException::withMessages([
            'body' => [
                'Only messages containing text can be edited.',
            ],
        ]);
    }

    $isLatestMessage = $this->isLatestMessage($chat, $message);

$updatedMessage = DB::transaction(function () use (
    $chat,
    $message,
    $data,
    $isLatestMessage
): Message {
    $message->update([
        'body' => trim($data['body']),
    ]);

    if ($isLatestMessage) {
        $chat->update([
            'last_message' => $message->body,
        ]);
    }

    return $message->refresh()->load([
        'sender',
        'attachments',
    ]);
});

// Broadcast only after the database transaction succeeds.
event(new MessageUpdated($updatedMessage));

return $updatedMessage;

}
public function deleteMessage(
    SellerUser $actor,
    int|string $chatId,
    int|string $messageId
): void {
    $chat = $this->findChatOrFail($chatId);

    $this->assertCanAccessChat($actor, $chat);

    $message = $chat->messages()
        ->with('attachments')
        ->findOrFail($messageId);

    $this->assertCanModifyMessage($actor, $message);

    $paths = $message->attachments
        ->pluck('path')
        ->filter()
        ->values()
        ->all();

    $isLatestMessage = $this->isLatestMessage($chat, $message);

    $chatId = $chat->getKey();
$messageId = $message->getKey();
$deletedById = $actor->getKey();
$deletedByType = $actor->getMorphClass();

    DB::transaction(function () use (
        $chat,
        $message,
        $isLatestMessage
    ): void {
        // Delete attachment records and the message record.
        $message->attachments()->delete();

        $message->delete();

        if ($isLatestMessage) {
            $this->refreshChatLastMessage($chat);
        }
    });
    event(new MessageDeleted(
    chatId: $chatId,
    messageId: $messageId,
    deletedById: $deletedById,
    deletedByType: $deletedByType
));

    // File storage is separate from the database transaction.
    $this->deleteStoredAttachments($paths);
}
private function assertCanModifyMessage(
    SellerUser $actor,
    Message $message
): void {
    $isSender = $message->sender_type === $actor->getMorphClass()
        && (string) $message->sender_id === (string) $actor->getKey();

    abort_unless(
        $isSender,
        403,
        'You can only modify your own messages.'
    );
}

private function isLatestMessage(
    Chat $chat,
    Message $message
): bool {
    $latestMessageId = $chat->messages()
        ->orderByDesc('id')
        ->value('id');

    return $latestMessageId !== null
        && (string) $latestMessageId === (string) $message->getKey();
}

private function refreshChatLastMessage(Chat $chat): void
{
    $latestMessage = $chat->messages()
        ->with('attachments')
        ->orderByDesc('id')
        ->first();

    $lastMessage = null;
    $lastMessageAt = null;

    if ($latestMessage !== null) {
        $lastMessage = $latestMessage->body
            ?: ($latestMessage->attachments->isNotEmpty()
                ? '[Attachment]'
                : null);

        $lastMessageAt = $latestMessage->created_at;
    }

    $chat->update([
        'last_message' => $lastMessage,
        'last_message_at' => $lastMessageAt,
    ]);
}

private function deleteStoredAttachments(array $paths): void
{
    if ($paths === []) {
        return;
    }

    try {
        $deleted = Storage::disk('public')->delete($paths);

        if (! $deleted) {
            report(new \RuntimeException(
                'Failed to delete one or more chat attachments.'
            ));
        }
    } catch (\Throwable $exception) {
        // Do not turn a successful database deletion into a failed
        // API response solely because storage cleanup failed.
        report($exception);
    }
}
}