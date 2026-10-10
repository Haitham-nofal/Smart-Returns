<?php

namespace App\Traits;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

trait ApiResponse
{
    /**
     * Send a standard success JSON response.
     */
    protected function successResponse(
        mixed $data = null,
        ?string $message = 'Success',
        int $statusCode = Response::HTTP_OK,
        array $extra = [],
    ): JsonResponse {
        $response = [
            'success' => true,
        ];

        if ($message !== null) {
            $response['message'] = $message;
        }

        $response['data'] = $data;

        if (!empty($extra)) {
            $response = array_merge($response, $extra);
        }

        return response()->json($response, $statusCode);
    }

    /**
     * Send a paginated JSON response with metadata and optional extra attributes.
     */
    protected function paginatedResponse(
        mixed $data,
        LengthAwarePaginator $paginator,
        ?string $message = 'Success',
        array $extra = [],
        int $statusCode = Response::HTTP_OK,
    ): JsonResponse {
        $response = [
            'success' => true,
        ];

        if ($message !== null) {
            $response['message'] = $message;
        }

        if (!empty($extra)) {
            $response = array_merge($response, $extra);
        }

        $response['data'] = $data;
        $response['meta'] = [
            'current_page' => $paginator->currentPage(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
        ];

        return response()->json($response, $statusCode);
    }

    /**
     * Send a standard error JSON response.
     */
    protected function errorResponse(
        string $message = 'An error occurred',
        mixed $errors = null,
        int $statusCode = Response::HTTP_BAD_REQUEST,
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors'  => $errors,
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

