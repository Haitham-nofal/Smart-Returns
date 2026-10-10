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
}

