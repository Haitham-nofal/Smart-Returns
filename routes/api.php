<?php
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\profile\ProfileController;
use App\Http\Controllers\Api\OverviewController;
use App\Http\Controllers\Api\SettingsController;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\ReturnRequestController;

use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/login/2fa', [AuthController::class, 'twoFactorVerification'])->middleware('throttle:2fa');
    Route::post('/refresh', [AuthController::class, 'refresh'])->middleware('throttle:refresh');
    Route::post('/forgotPassword', [AuthController::class, 'forgotPassword']);
    Route::post('/forgot-password/verify', [AuthController::class, 'verifyForgotPasswordOtp'])
        ->middleware('throttle:2fa');
    Route::post('/resetPassword', [AuthController::class, 'resetPassword']);
});
Route::middleware('auth:api')->prefix('user')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/', [ProfileController::class, 'show']);
    Route::put('/', [ProfileController::class, 'edit']);
    Route::post('/email/request', [ProfileController::class, 'requestEmailChange']);
    Route::post('/email/verify', [ProfileController::class, 'verifyEmailChange']);
    Route::post('/TwofactorConfigration', [ProfileController::class, 'TwofactorConfigration']);
});

Route::get('/overview',[OverviewController::class, 'getOverview']);
Route::get('settings/return-policies',[SettingsController::class, 'show']);

 Route::get('/return-requests', [ReturnRequestController::class, 'index'])->name('api.return-requests.index');

