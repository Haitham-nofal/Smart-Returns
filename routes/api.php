<?php

use App\Http\Controllers\Api\ReturnRequestController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth:seller'])->group(function (): void {
    Route::get('/return-requests', [ReturnRequestController::class, 'index'])
        ->name('api.return-requests.index');
});
