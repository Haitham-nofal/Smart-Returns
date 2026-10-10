<?php

use App\Http\Controllers\Api\ExchangeController;
use App\Http\Controllers\Api\RefundController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Phase 1: Refunds Listing, Export & Details (FR-RF-01, FR-RF-02)
Route::get('/refunds', [RefundController::class, 'index']);
Route::get('/refunds/export', [RefundController::class, 'export']);
Route::get('/refunds/{refund}', [RefundController::class, 'show']);

// Exchanges Listing & Details
Route::get('/exchanges', [ExchangeController::class, 'index']);
Route::get('/exchanges/{exchange}', [ExchangeController::class, 'show']);
