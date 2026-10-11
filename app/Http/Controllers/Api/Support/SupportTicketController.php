<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\AssignSupportTicketRequest;
use App\Http\Requests\Support\SupportTicketIndexRequest;
use App\Http\Requests\Support\SupportTicketRequest;
use App\Http\Requests\Support\UpdateSupportTicketStatusRequest;
use App\Http\Resources\Support\SupportTicketResource;
use App\Models\SupportAgent;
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

    /**
     * GET /api/support
     */
    public function index(
        SupportTicketIndexRequest $request
    ): JsonResponse {
        $user = $request->user();

        $tickets = $this->supportTicketService->getTickets(
            sellerId: (int) $user->seller_id,
            filters: $request->validated(),
            isOwner: $user->isOwner()
        );

        $lastPage = $tickets->lastPage();

        $pages = $lastPage <= 3
            ? range(1, $lastPage)
            : [1, 2, 3, '...', $lastPage];

        return $this->successResponse(
            [
                'tickets' => SupportTicketResource::collection(
                    collect($tickets->items())
                ),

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

    /**
     * GET /api/support-agents
     */
    public function agents(Request $request): JsonResponse
    {
        abort_unless(
            $request->user()?->isOwner(),
            403,
            'Only the owner can view support agents.'
        );

        $agents = SupportAgent::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'email',
                'avatar_url',
            ]);

        return $this->successResponse(
            [
                'agents' => $agents,
            ],
            'Support agents retrieved successfully'
        );
    }

    /**
     * POST /api/support
     */
    public function store(
        SupportTicketRequest $request
    ): JsonResponse {
        $user = $request->user();

        $ticket = $this->supportTicketService->createTicket(
            sellerId: (int) $user->seller_id,
            createdBy: (int) $user->id,
            data: $request->validated()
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
        $user = $request->user();

        $ticket = $this->supportTicketService->getTicket(
            ticket: $support,
            sellerId: (int) $user->seller_id,
            isOwner: $user->isOwner()
        );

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
        $user = $request->user();

        $ticket = $this->supportTicketService->updateTicket(
            ticket: $support,
            sellerId: (int) $user->seller_id,
            data: $request->validated(),
            isOwner: $user->isOwner()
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
        $user = $request->user();

        $this->supportTicketService->deleteTicket(
            ticket: $support,
            sellerId: (int) $user->seller_id,
            isOwner: $user->isOwner()
        );

        return $this->successResponse(
            null,
            'Ticket deleted successfully'
        );
    }

    /**
     * PATCH /api/support/{support}/assign
     */
    public function assign(
        AssignSupportTicketRequest $request,
        SupportTicket $support
    ): JsonResponse {
        $user = $request->user();

        $ticket = $this->supportTicketService->assignAgent(
            ticket: $support,
            sellerId: (int) $user->seller_id,
            agentId: $request->validated('assigned_agent_id') !== null
                ? (int) $request->validated('assigned_agent_id')
                : null,
            isOwner: $user->isOwner()
        );

        return $this->successResponse(
            new SupportTicketResource($ticket),
            'Support agent assigned successfully'
        );
    }

    /**
     * PATCH /api/support/{support}/status
     */
    public function updateStatus(
        UpdateSupportTicketStatusRequest $request,
        SupportTicket $support
    ): JsonResponse {
        $user = $request->user();

        $ticket = $this->supportTicketService->updateTicketStatus(
            ticket: $support,
            sellerId: (int) $user->seller_id,
            status: $request->validated('status'),
            isOwner: $user->isOwner()
        );

        return $this->successResponse(
            new SupportTicketResource($ticket),
            'Ticket status updated successfully'
        );
    }

    /**
     * PATCH /api/support/{support}/close
     */
    public function close(
        Request $request,
        SupportTicket $support
    ): JsonResponse {
        $user = $request->user();

        abort_unless(
            $user?->isOwner(),
            403,
            'Only the owner can close tickets.'
        );

        $ticket = $this->supportTicketService->updateTicketStatus(
            ticket: $support,
            sellerId: (int) $user->seller_id,
            status: 'closed',
            isOwner: true
        );

        return $this->successResponse(
            new SupportTicketResource($ticket),
            'Ticket closed successfully'
        );
    }
}