<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendMessageRequest;
use App\Http\Requests\UpdateMessageRequest;
use App\Http\Resources\ChatResource;
use App\Http\Resources\MessageResource;
use App\Models\SellerUser;
use App\Services\Chat\ChatService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ChatController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ChatService $chatService
    ) {}

    public function openForTicket(
        Request $request,
        string $ticketId
    ): JsonResponse {
        $actor = $this->actor($request);

        $chat = $this->chatService->openForTicket(
            $actor,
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
        $actor = $this->actor($request);

        $validated = $request->validate([
            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $messages = $this->chatService->listMessages(
            $actor,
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
        $actor = $this->actor($request);

        $message = $this->chatService->sendMessage(
            $actor,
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
        $actor = $this->actor($request);

        $message = $this->chatService->updateMessage(
            $actor,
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
        $actor = $this->actor($request);

        $this->chatService->deleteMessage(
            $actor,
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
        $actor = $this->actor($request);

        $updatedCount = $this->chatService->markMessagesAsRead(
            $actor,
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