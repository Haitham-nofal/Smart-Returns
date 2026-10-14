<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Http\Resources\Support\TicketAttachmentResource;
use App\Models\SupportTicket;
use App\Services\Support\SupportTicketService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class SupportTicketAttachmentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly SupportTicketService $supportTicketService
    ) {
    }

    /**
     * GET /api/support/{support}/attachments
     */
    public function index(
        SupportTicket $support
    ): JsonResponse {
        Gate::authorize('view', $support);

        $attachments = $this->supportTicketService
            ->getAttachments($support);

        return $this->successResponse(
            [
                'attachments' => TicketAttachmentResource::collection(
                    $attachments
                ),
            ],
            'Ticket attachments retrieved successfully'
        );
    }
}