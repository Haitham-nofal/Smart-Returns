<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Models\SupportAgent;
use App\Services\Support\SupportAgentService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SupportAgentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly SupportAgentService $supportAgentService
    ) {
    }

    /**
     * GET /api/support-agents
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', SupportAgent::class);

        return $this->successResponse(
            [
                'agents' => $this->supportAgentService->getActiveAgents(),
            ],
            'Support agents retrieved successfully'
        );
    }
}