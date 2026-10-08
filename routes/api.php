<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RefundController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

$routes = function (): void {
    // Public Authentication
    Route::post('/login', [AuthController::class, 'login']);

    // Protected Auth Routes
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });

    // Phase 1: Refunds Listing, Export & Details (FR-RF-01, FR-RF-02)
    Route::get('/refunds', [RefundController::class, 'index']);
    Route::get('/refunds/export', [RefundController::class, 'export']);
    Route::get('/refunds/{id}', [RefundController::class, 'show']);
};

// Support both /api/v1/... and /api/... prefixes
Route::prefix('v1')->group($routes);
$routes();
