<?php

namespace App\Services\Chat;

use App\Events\MessageDeleted;
use App\Events\MessageSent;
use App\Events\MessageUpdated;
use App\Models\Chat;
use App\Models\Message;
use App\Models\SellerUser;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ChatMessageService
{
    public function __construct(
        private readonly ChatAccessService $chatAccessService
    ) {
    }

    /**
     * Send a message and store its attachments.
     */
    public function sendMessage(
        SellerUser $actor,
        int|string $chatId,
        array $data
    ): Message {
        $chat = $this->chatAccessService->findAccessibleChat(
            $actor,
            $chatId
        );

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

                    $attachmentType = $this->resolveAttachmentType($file);

                    $message->attachments()->create([
                        'type' => $attachmentType,
                        'path' => $path,
                        'mime_type' => $file->getMimeType(),
                        'size' => $file->getSize(),
                    ]);
                }

                $message->load('attachments');

                $chat->update([
                    'last_message' => $message->body
                        ?: '[Attachment]',
                    'last_message_at' => $message->created_at ?? now(),
                ]);

                return $message->load('sender');
            });
        } catch (Throwable $exception) {
            $this->deleteStoredAttachments($storedPaths);

            throw $exception;
        }

        // Broadcast only after the transaction succeeds.
        event(new MessageSent($message));

        return $message;
    }

    /**
     * Update a text message owned by the authenticated sender.
     */
    public function updateMessage(
        SellerUser $actor,
        int|string $chatId,
        int|string $messageId,
        array $data
    ): Message {
        $chat = $this->chatAccessService->findAccessibleChat(
            $actor,
            $chatId
        );

        $message = $chat->messages()->findOrFail($messageId);

        $this->assertCanModifyMessage($actor, $message);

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

        event(new MessageUpdated($updatedMessage));

        return $updatedMessage;
    }

    /**
     * Delete a message owned by the authenticated sender.
     */
    public function deleteMessage(
        SellerUser $actor,
        int|string $chatId,
        int|string $messageId
    ): void {
        $chat = $this->chatAccessService->findAccessibleChat(
            $actor,
            $chatId
        );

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

        $deletedChatId = $chat->getKey();
        $deletedMessageId = $message->getKey();
        $deletedById = $actor->getKey();
        $deletedByType = $actor->getMorphClass();

        DB::transaction(function () use (
            $chat,
            $message,
            $isLatestMessage
        ): void {
            $message->attachments()->delete();

            $message->delete();

            if ($isLatestMessage) {
                $this->refreshChatLastMessage($chat);
            }
        });

        event(new MessageDeleted(
            chatId: $deletedChatId,
            messageId: $deletedMessageId,
            deletedById: $deletedById,
            deletedByType: $deletedByType
        ));

        // Storage cleanup is independent of the database transaction.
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
                ?: (
                    $latestMessage->attachments->isNotEmpty()
                        ? '[Attachment]'
                        : null
                );

            $lastMessageAt = $latestMessage->created_at;
        }

        $chat->update([
            'last_message' => $lastMessage,
            'last_message_at' => $lastMessageAt,
        ]);
    }

    private function resolveMessageType(UploadedFile $file): string
    {
        $mime = $file->getMimeType() ?: '';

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

    private function resolveAttachmentType(
        UploadedFile $file
    ): string {
        return match ($this->resolveMessageType($file)) {
            'image' => 'image',
            'video' => 'video',
            'audio' => 'voice',
            'pdf' => 'pdf',
            default => 'file',
        };
    }

    private function deleteStoredAttachments(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        try {
            $deleted = Storage::disk('public')->delete($paths);

            if (! $deleted) {
                report(new RuntimeException(
                    'Failed to delete one or more chat attachments.'
                ));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}