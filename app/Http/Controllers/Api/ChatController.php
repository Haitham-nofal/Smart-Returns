<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendMessageRequest;
use App\Http\Requests\UpdateMessageRequest;
use App\Http\Resources\ChatResource;
use App\Http\Resources\MessageResource;
use App\Models\SellerUser;
use App\Services\Chat\ChatMessageService;
use App\Services\Chat\ChatService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ChatController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ChatService $chatService,
        private readonly ChatMessageService $chatMessageService
    ) {
    }

    public function openForTicket(
        Request $request,
        string $ticketId
    ): JsonResponse {
        $chat = $this->chatService->openForTicket(
            $this->actor($request),
            $ticketId
        );

        return $this->successResponse(
            data: (new ChatResource($chat))->resolve($request),
            message: 'Chat opened successfully.'
        );
    }

    public function indexMessages(
        Request $request,
        string $chatId
    ): JsonResponse {
        $validated = $request->validate([
            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $messages = $this->chatService->listMessages(
            $this->actor($request),
            $chatId,
            (int) ($validated['per_page'] ?? 20)
        );

        return $this->paginatedResponse(
            data: MessageResource::collection(
                $messages->getCollection()
            )->resolve($request),
            paginator: $messages,
            message: 'Messages retrieved successfully.'
        );
    }

    public function storeMessage(
        SendMessageRequest $request,
        string $chatId
    ): JsonResponse {
        $message = $this->chatMessageService->sendMessage(
            $this->actor($request),
            $chatId,
            $request->validated()
        );

        return $this->successResponse(
            data: (new MessageResource($message))->resolve($request),
            message: 'Message sent successfully.',
            statusCode: Response::HTTP_CREATED
        );
    }

    public function updateMessage(
        UpdateMessageRequest $request,
        string $chatId,
        string $messageId
    ): JsonResponse {
        $message = $this->chatMessageService->updateMessage(
            $this->actor($request),
            $chatId,
            $messageId,
            $request->validated()
        );

        return $this->successResponse(
            data: (new MessageResource($message))->resolve($request),
            message: 'Message updated successfully.'
        );
    }

    public function destroyMessage(
        Request $request,
        string $chatId,
        string $messageId
    ): JsonResponse {
        $this->chatMessageService->deleteMessage(
            $this->actor($request),
            $chatId,
            $messageId
        );

        return $this->successResponse(
            data: [
                'id' => $messageId,
            ],
            message: 'Message deleted successfully.'
        );
    }

    public function markAsRead(
        Request $request,
        string $chatId
    ): JsonResponse {
        $updatedCount = $this->chatService->markMessagesAsRead(
            $this->actor($request),
            $chatId
        );

        return $this->successResponse(
            data: [
                'updated_count' => $updatedCount,
            ],
            message: 'Messages marked as read.'
        );
    }

    private function actor(Request $request): SellerUser
    {
        $actor = $request->user();

        abort_unless(
            $actor !== null,
            Response::HTTP_UNAUTHORIZED,
            'Unauthenticated.'
        );

        abort_unless(
            $actor instanceof SellerUser,
            Response::HTTP_FORBIDDEN,
            'Unsupported authenticated user.'
        );

        return $actor;
    }
}