<?php

use App\Http\Controllers\NotificationController;
// use App\Models\Notification;
use Illuminate\Support\Facades\Route;

// This Should have the JWT auth middleware
Route::get('notifications', [NotificationController::class, 'index']);

Route::get('notifications/count', [NotificationController::class, 'unreadCount']);

Route::patch('notifications/{notification}/read', [NotificationController::class, 'read']);

Route::patch('notifications/read-all', [NotificationController::class, 'readAll']);

Route::delete('notifications/{notification}', [NotificationController::class, 'destroy']);

Route::post('notifications/device-token', [NotificationController::class, 'registerDeviceToken']);
Route::delete('notifications/device-token', [NotificationController::class, 'removeDeviceToken']);

