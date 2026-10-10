<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExchangeResource;
use App\Models\ExchangeRequest;
use App\Services\ExchangeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class ExchangeController extends Controller
{
    public function __construct(
        protected ExchangeService $exchangeService
    ) {}

    /**
     * Display a listing of exchange requests.
     * Supports optional status filtering ('all', 'completed', 'pending', 'rejected') and optional pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $status  = $request->query('status');
        $perPage = $request->has('per_page') ? (int) $request->query('per_page') : null;

        $result = $this->exchangeService->listExchanges($status, $perPage);

        if ($result instanceof LengthAwarePaginator) {
            return $this->paginatedResponse(
                data: ExchangeResource::collection($result),
                paginator: $result,
                message: 'Exchange requests retrieved successfully'
            );
        }

        return $this->successResponse(
            data: ExchangeResource::collection($result),
            message: 'Exchange requests retrieved successfully'
        );
    }

    /**
     * Display the specified exchange request.
     */
    public function show(ExchangeRequest $exchange): JsonResponse
    {
        return $this->successResponse(
            data: ExchangeResource::make($exchange->loadMissing('customer')),
            message: 'Exchange request retrieved successfully'
        );
    }
}
