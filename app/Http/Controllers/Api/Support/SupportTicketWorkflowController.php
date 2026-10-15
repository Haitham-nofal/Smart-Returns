<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\AssignSupportTicketRequest;
use App\Http\Requests\Support\UpdateSupportTicketDetailsRequest;
use App\Http\Requests\Support\UpdateSupportTicketStatusRequest;
use App\Http\Resources\Support\SupportTicketResource;
use App\Models\SupportTicket;
use App\Services\Support\SupportTicketService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SupportTicketWorkflowController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly SupportTicketService $supportTicketService
    ) {
    }

    public function assign(
        AssignSupportTicketRequest $request,
        SupportTicket $support
    ): JsonResponse {
        Gate::authorize('assignAgent', $support);

        $agentId = $request->validated('assigned_agent_id');

        $ticket = $this->supportTicketService->assignAgent(
            ticket: $support,
            agentId: $agentId !== null ? (int) $agentId : null
        );

        return $this->successResponse(
            new SupportTicketResource($ticket),
            'Support agent assigned successfully'
        );
    }

    public function updateStatus(
        UpdateSupportTicketStatusRequest $request,
        SupportTicket $support
    ): JsonResponse {
        Gate::authorize('updateStatus', $support);

        $ticket = $this->supportTicketService->updateTicketStatus(
            ticket: $support,
            status: (string) $request->validated('status')
        );

        return $this->successResponse(
            new SupportTicketResource($ticket),
            'Ticket status updated successfully'
        );
    }

    
public function updateDetails(
    UpdateSupportTicketDetailsRequest $request,
    SupportTicket $support
): JsonResponse {
    Gate::authorize('updateStatus', $support);

    $ticket = $this->supportTicketService->updateTicketDetails(
        ticket: $support,
        data: $request->validated()
    );

    return $this->successResponse(
        new SupportTicketResource($ticket),
        'Support ticket details updated successfully'
    );
}


    public function close(
        Request $request,
        SupportTicket $support
    ): JsonResponse {
        Gate::authorize('close', $support);

        $ticket = $this->supportTicketService->closeTicket($support);

        return $this->successResponse(
            new SupportTicketResource($ticket),
            'Ticket closed successfully'
        );
    }
}