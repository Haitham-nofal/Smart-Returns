<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\SupportTicketIndexRequest;
use App\Http\Requests\Support\SupportTicketRequest;
use App\Http\Resources\Support\SupportTicketResource;
use App\Models\SupportTicket;
use App\Services\Support\SupportTicketService;
use App\Support\Api\PaginationMeta;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class SupportTicketController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected SupportTicketService $supportTicketService
    ) {
    }

    /**
     * GET /api/support
     */
    public function index(
        SupportTicketIndexRequest $request
    ): JsonResponse {
        Gate::authorize('viewAny', SupportTicket::class);

        $user = $request->user();

        $tickets = $this->supportTicketService->getTickets(
            sellerId: (int) $user->seller_id,
            filters: $request->validated(),
            isOwner: $user->isOwner()
        );

        return $this->successResponse(
            [
                'tickets' => SupportTicketResource::collection(
                    $tickets->getCollection()
                ),
                'pagination' => PaginationMeta::from($tickets),
            ],
            'Tickets retrieved successfully'
        );
    }

    /**
     * POST /api/support
     */
    public function store(
        SupportTicketRequest $request
    ): JsonResponse {
        Gate::authorize('create', SupportTicket::class);

        $user = $request->user();

        $data = $request->safe()->except(['attachments']);

        $attachments = array_values(
            array_filter(
                (array) $request->file('attachments', [])
            )
        );

        $ticket = $this->supportTicketService->createTicket(
            sellerId: (int) $user->seller_id,
            createdBy: (int) $user->id,
            data: $data,
            attachments: $attachments
        );

        return $this->successResponse(
            new SupportTicketResource($ticket),
            'Ticket created successfully',
            Response::HTTP_CREATED
        );
    }

    /**
     * GET /api/support/{support}
     */
    public function show(
        Request $request,
        SupportTicket $support
    ): JsonResponse {
        Gate::authorize('view', $support);

        $ticket = $this->supportTicketService->getTicket($support);

        return $this->successResponse(
            new SupportTicketResource($ticket),
            'Ticket retrieved successfully'
        );
    }

    /**
     * PUT/PATCH /api/support/{support}
     */
    public function update(
        SupportTicketRequest $request,
        SupportTicket $support
    ): JsonResponse {
        Gate::authorize('update', $support);

        $data = $request->safe()->except(['attachments']);

        $ticket = $this->supportTicketService->updateTicket(
            ticket: $support,
            data: $data
        );

        return $this->successResponse(
            new SupportTicketResource($ticket),
            'Ticket updated successfully'
        );
    }

    /**
     * DELETE /api/support/{support}
     */
    public function destroy(
        Request $request,
        SupportTicket $support
    ): JsonResponse {
        Gate::authorize('delete', $support);

        $this->supportTicketService->deleteTicket($support);

        return $this->successResponse(
            null,
            'Ticket deleted successfully'
        );
    }
    
}