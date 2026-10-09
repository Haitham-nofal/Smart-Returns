<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendMessageRequest;
use App\Http\Resources\ChatResource;
use App\Http\Resources\MessageResource;
use App\Models\Chat;
use App\Models\ReturnRequest;
use App\Models\SellerUser;
use App\Models\User;
use App\Services\Chat\ChatService;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function __construct(
        private readonly ChatService $chatService
    ) {}

    public function openForTicket(
        Request $request,
        ReturnRequest $ticket
    ) {
        $actor = $this->actor($request);

        $chat = $this->chatService->openForTicket(
            $actor,
            $ticket
        );

        return (new ChatResource($chat))->additional([
            'success' => true,
            'message' => 'Chat opened successfully.',
        ]);
    }

    public function indexMessages(Request $request, Chat $chat)
    {
        $actor = $this->actor($request);

        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $messages = $this->chatService->listMessages(
            $actor,
            $chat,
            (int) ($validated['per_page'] ?? 20)
        );

        return MessageResource::collection($messages)->additional([
            'success' => true,
            'message' => 'Messages retrieved successfully.',
        ]);
    }

    public function storeMessage(
        SendMessageRequest $request,
        Chat $chat
    ) {
        $actor = $this->actor($request);

        $message = $this->chatService->sendMessage(
            $actor,
            $chat,
            $request->validated()
        );

        return (new MessageResource($message))
            ->additional([
                'success' => true,
                'message' => 'Message sent successfully.',
            ])
            ->response()
            ->setStatusCode(201);
    }

    public function markAsRead(Request $request, Chat $chat)
    {
        $actor = $this->actor($request);

        $count = $this->chatService->markMessagesAsRead(
            $actor,
            $chat
        );

        return response()->json([
            'success' => true,
            'message' => 'Messages marked as read.',
            'data' => [
                'updated_count' => $count,
            ],
        ]);
    }

    private function actor(Request $request): User|SellerUser
    {
        $actor = $request->user();

        abort_unless(
            $actor instanceof User || $actor instanceof SellerUser,
            403,
            'Unsupported authenticated user.'
        );

        return $actor;
    }
}