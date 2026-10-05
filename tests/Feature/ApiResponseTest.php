<?php

namespace Tests\Feature;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    public function test_controller_returns_a_success_payload_with_the_requested_status(): void
    {
        Route::get('/test-api-success', function () {
            return (new class extends Controller
            {
                public function __invoke(): JsonResponse
                {
                    return $this->successResponse(['id' => 1], 'Created successfully', 201);
                }
            })();
        });

        $this->getJson('/test-api-success')
            ->assertCreated()
            ->assertExactJson([
                'success' => true,
                'message' => 'Created successfully',
                'data' => ['id' => 1],
            ]);
    }

    public function test_controller_returns_field_errors_with_the_requested_status(): void
    {
        Route::get('/test-api-error', function () {
            return (new class extends Controller
            {
                public function __invoke(): JsonResponse
                {
                    return $this->errorResponse('Validation failed', ['email' => ['Email is required.']], 422);
                }
            })();
        });

        $this->getJson('/test-api-error')
            ->assertUnprocessable()
            ->assertExactJson([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => ['email' => ['Email is required.']],
            ]);
    }
}
