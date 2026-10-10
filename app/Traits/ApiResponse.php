<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

trait ApiResponse
{
    protected function successResponse(
        mixed $data = null,
        string $message = 'Success',
        int $statusCode = Response::HTTP_OK,
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $statusCode);
    }

    protected function errorResponse(
        string $message = 'An error occurred',
        mixed $errors = null,
        int $statusCode = Response::HTTP_BAD_REQUEST,
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $statusCode);
    }

    protected function paginatedResponse(
        mixed $paginator,
        ?string $resourceClass = null,
        string $key = 'items',
        string $message = 'Success',
        int $statusCode = Response::HTTP_OK,
    ): JsonResponse {
        $items = $resourceClass
            ? $resourceClass::collection($paginator)
            : $paginator->items();

        return $this->successResponse([
            $key => $items,
            'pagination' => [
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page'     => (int) $paginator->perPage(),
                    'total'        => $paginator->total(),
                    'last_page'    => $paginator->lastPage(),
                    'from'         => $paginator->firstItem(),
                    'to'           => $paginator->lastItem(),
                ],
                'links' => [
                    'first' => $paginator->url(1),
                    'last'  => $paginator->url($paginator->lastPage()),
                    'prev'  => $paginator->previousPageUrl(),
                    'next'  => $paginator->nextPageUrl(),
                ],
            ],
        ], $message, $statusCode);
    }
}
