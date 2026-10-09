<?php

use App\Http\Controllers\Api\OverviewController;
use App\Http\Controllers\Api\SettingsController;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\ReturnRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/overview',[OverviewController::class, 'getOverview']);
Route::get('settings/return-policies',[SettingsController::class, 'show']);

 Route::get('/return-requests', [ReturnRequestController::class, 'index'])->name('api.return-requests.index');
