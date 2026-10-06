<?php

use App\Http\Controllers\Api\ReturnRequestController;
use App\Http\Middleware\AuthenticateSeller;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', AuthenticateSeller::class])->group(function (): void {
    Route::get('/return-requests', [ReturnRequestController::class, 'index'])
        ->name('api.return-requests.index');
});
