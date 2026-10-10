<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\SupportTicketIndexRequest;
use App\Http\Requests\Support\SupportTicketRequest;
use App\Http\Resources\Support\SupportTicketResource;
use App\Models\SupportTicket;
use App\Services\Support\SupportTicketService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SupportTicketController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected SupportTicketService $supportTicketService
    ) {
    }

public function index(
    SupportTicketIndexRequest $request
): JsonResponse {
    $user = $request->user();

    $tickets = $this->supportTicketService->getTickets(
        sellerId: $user->seller_id,
        filters: $request->validated()
    );

    $lastPage = $tickets->lastPage();

    $pages = $lastPage <= 3
        ? range(1, $lastPage)
        : [1, 2, 3, '...', $lastPage];

    return $this->successResponse(
        [
            'tickets' => SupportTicketResource::collection($tickets->items()),

            'pagination' => [
                'current_page' => $tickets->currentPage(),
                'per_page' => $tickets->perPage(),
                'total' => $tickets->total(),
                'last_page' => $lastPage,

                'pages' => $pages,

                'from' => $tickets->firstItem(),
                'to' => $tickets->lastItem(),

                'prev_page_url' => $tickets->previousPageUrl(),
                'next_page_url' => $tickets->nextPageUrl(),
            ],
        ],
        'Tickets retrieved successfully'
    );
}

    public function store(SupportTicketRequest $request): JsonResponse
    {
        $user = $request->user();

        $ticket = $this->supportTicketService->createTicket(
            sellerId: $user->seller_id,
            createdBy: $user->id,
            data: $request->validated()
        );

        return $this->successResponse(
            new SupportTicketResource($ticket),
            'Ticket created successfully',
            Response::HTTP_CREATED
        );
    }

    public function show(SupportTicket $support): JsonResponse
    {
        $user = request()->user();

        $ticket = $this->supportTicketService->getTicket(
            ticket: $support,
            sellerId: $user->seller_id
        );

        return $this->successResponse(
            new SupportTicketResource($ticket),
            'Ticket retrieved successfully'
        );
    }

    public function update(
        SupportTicketRequest $request,
        SupportTicket $support
    ): JsonResponse {
        $user = $request->user();

        $ticket = $this->supportTicketService->updateTicket(
            ticket: $support,
            sellerId: $user->seller_id,
            data: $request->validated()
        );

        return $this->successResponse(
            new SupportTicketResource($ticket),
            'Ticket updated successfully'
        );
    }

    public function destroy(SupportTicket $support): JsonResponse
    {
        $user = request()->user();

        $this->supportTicketService->deleteTicket(
            ticket: $support,
            sellerId: $user->seller_id
        );

        return $this->successResponse(
            null,
            'Ticket deleted successfully'
        );
    }
}