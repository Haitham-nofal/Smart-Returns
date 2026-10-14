<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Analytics\ReturnAnalyticsRequest;
use App\Http\Resources\Analytics\ReturnCustomerResource;
use App\Http\Resources\Analytics\ReturnProductResource;
use App\Http\Resources\Analytics\ReturnReasonResource;
use App\Services\Analysis\ReturnAnalyticsService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class AnalyticsController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected ReturnAnalyticsService $analyticsService
    ) {}

    public function returnsOverTime(ReturnAnalyticsRequest $request): JsonResponse
    {
        return $this->successResponse(
            $this->analyticsService->getReturnsOverTime($this->resolveSellerId($request), $request->validated()),
            'Returns over time retrieved successfully'
        );
    }

    public function returnsByReason(ReturnAnalyticsRequest $request): JsonResponse
    {
        $data = $this->analyticsService->getReturnsByReason($this->resolveSellerId($request), $request->validated());

        return $this->successResponse(
            ReturnReasonResource::collection(collect($data)),
            'Returns by reason retrieved successfully'
        );
    }

    public function returnsByProduct(ReturnAnalyticsRequest $request): JsonResponse
    {
        $data = $this->analyticsService->getReturnsByProduct($this->resolveSellerId($request), $request->validated());

        return $this->successResponse(
            ReturnProductResource::collection(collect($data)),
            'Returns by product retrieved successfully'
        );
    }

    public function returnsByCustomer(ReturnAnalyticsRequest $request): JsonResponse
    {
        $data = $this->analyticsService->getReturnsByCustomer($this->resolveSellerId($request), $request->validated());

        return $this->successResponse(
            new ReturnCustomerResource($data),
            'Returns by customer retrieved successfully'
        );
    }

    public function financialImpact(ReturnAnalyticsRequest $request): JsonResponse
    {
        return $this->successResponse(
            $this->analyticsService->getFinancialImpact($this->resolveSellerId($request), $request->validated()),
            'Financial impact retrieved successfully'
        );
    }

    public function returnFunnel(ReturnAnalyticsRequest $request): JsonResponse
    {
        return $this->successResponse(
            $this->analyticsService->getReturnFunnel($this->resolveSellerId($request), $request->validated()),
            'Return funnel retrieved successfully'
        );
    }

    protected function resolveSellerId(ReturnAnalyticsRequest $request): ?int
    {
        return $request->validated('seller_id') ?? $request->user()?->seller_id;
    }
}