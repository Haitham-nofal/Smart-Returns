<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OverviewRequest;
use App\Services\OverviewService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OverviewController extends Controller
{
    //
    use ApiResponse;
    protected OverviewService $overviewService;
    public function __construct(OverviewService $overviewService)
    {
        $this->overviewService = $overviewService;
    }

    public function getOverview(OverviewRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $sellerId = $request->user()->seller_id ??  1;
       $dateFrom = $validated['date_from'] ?? null;
    $dateTo   = $validated['date_to'] ?? null;

        $data=$this->overviewService->getOverview($sellerId, $dateFrom, $dateTo);
        return $this->successResponse($data,"retrieved successfully ");
    }
}
