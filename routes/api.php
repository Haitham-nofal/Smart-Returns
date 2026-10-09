<?php
use App\Http\Controllers\Api\AnalyticsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('analytics')->group(function () {
    Route::get('/returns-over-time', [AnalyticsController::class, 'returnsOverTime']);
    Route::get('/returns-by-reason', [AnalyticsController::class, 'returnsByReason']);
    Route::get('/returns-by-product', [AnalyticsController::class, 'returnsByProduct']);
    Route::get('/returns-by-customer', [AnalyticsController::class, 'returnsByCustomer']);
    Route::get('/financial-impact', [AnalyticsController::class, 'financialImpact']);
    Route::get('/return-funnel', [AnalyticsController::class, 'returnFunnel']);
});