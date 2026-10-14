<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexReturnRequestsRequest;
use App\Http\Resources\ReturnRequestResource;
use App\Models\ReturnRequest;
use Illuminate\Http\JsonResponse;

class ReturnRequestController extends Controller
{
    public function index(IndexReturnRequestsRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $status = $filters['status'] ?? null;

        $returns = ReturnRequest::query()
            ->with('items')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 10, ['*'], 'page', $filters['page'] ?? 1);

        return $this->successResponse([
            'items' => ReturnRequestResource::collection($returns->getCollection()),
            'pagination' => [
                'current_page' => $returns->currentPage(),
                'per_page' => $returns->perPage(),
                'total' => $returns->total(),
                'last_page' => $returns->lastPage(),
                'from' => $returns->firstItem(),
                'to' => $returns->lastItem(),
            ],
        ], 'Return requests retrieved successfully.');
    }
}
