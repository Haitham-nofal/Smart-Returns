<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexRefundRequest;
use App\Http\Resources\RefundDetailResource;
use App\Http\Resources\RefundListResource;
use App\Http\Resources\RefundSummaryResource;
use App\Services\RefundService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RefundController extends Controller
{
    public function __construct(
        protected RefundService $refundService
    ) {}

    /**
     * Display a listing of refunds with status tab counts (FR-RF-01, FR-RF-02).
     * Single-user scope: returns all platform data formatted strictly for table rows.
     */
    public function index(IndexRefundRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $perPage = (int) $request->input('per_page', 15);

        $result = $this->refundService->listRefunds(null, $filters, $perPage);

        return $this->paginatedResponse(
            data: RefundListResource::collection($result['refunds']),
            paginator: $result['refunds'],
            message: 'Refunds retrieved successfully',
            extra: [
                'counts' => RefundSummaryResource::make($result['counts'])->resolve(),
            ]
        );
    }

    /**
     * Export refunds matching current filters as a streamed CSV file.
     */
    public function export(IndexRefundRequest $request): StreamedResponse
    {
        $filters = $request->validated();

        return $this->refundService->exportRefundsToCsv(null, $filters);
    }

    /**
     * Display the specified refund details (View Details modal/drawer).
     */
    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $refund = $this->refundService->getRefund($id, null);

            return $this->successResponse(
                data: new RefundDetailResource($refund),
                message: 'Refund retrieved successfully'
            );
        } catch (ModelNotFoundException $e) {
            return $this->errorResponse(
                message: 'Refund not found.',
                statusCode: Response::HTTP_NOT_FOUND
            );
        }
    }
}
