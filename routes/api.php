<?php

use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\profile\ProfileController;
use App\Http\Controllers\Api\OverviewController;
use App\Http\Controllers\Api\SettingsController;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\ReturnRequestController;
use App\Http\Controllers\Api\Support\SupportTicketController;
use App\Http\Controllers\Api\Support\SupportTicketWorkflowController;
use App\Http\Controllers\Api\Support\SupportAgentController;
use App\Http\Controllers\Api\ExchangeController;
use App\Http\Controllers\Api\RefundController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\FaqController;
use App\Http\Controllers\Api\ContactChannelController;
use App\Http\Controllers\Api\ContactMessageController;
use App\Http\Controllers\Api\Support\SupportTicketAttachmentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:api')->group(function () {
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('/count', [NotificationController::class, 'unreadCount']);
        Route::patch('/read-all', [NotificationController::class, 'readAll']);
        Route::patch('/{notification}/read', [NotificationController::class, 'read']);
        Route::post('/device-token', [NotificationController::class, 'registerDeviceToken']);
        Route::delete('/device-token', [NotificationController::class, 'removeDeviceToken']);
        Route::delete('/{notification}', [NotificationController::class, 'destroy']);
    });

    // Phase 1: Refunds Listing, Export & Details (FR-RF-01, FR-RF-02)
    Route::get('/refunds', [RefundController::class, 'index']);
    Route::get('/refunds/export', [RefundController::class, 'export']);
    Route::get('/refunds/{refund}', [RefundController::class, 'show']);

    // Exchanges Listing & Details
    Route::get('/exchanges', [ExchangeController::class, 'index']);
    Route::get('/exchanges/{exchange}', [ExchangeController::class, 'show']);
});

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

Route::get('/overview', [OverviewController::class, 'getOverview']);
Route::get('settings/return-policies', [SettingsController::class, 'show']);



Route::middleware('auth:api')->prefix('settings/policies')->group(function () {
    Route::post('/documents/{type}', [SettingsController::class, 'updateDocument',]);
});



Route::get('/return-requests', [ReturnRequestController::class, 'index'])->name('api.return-requests.index');

//##================analysis_api======================##


Route::middleware('auth:api')
    ->prefix('analytics')
    ->group(function () {
        Route::get('/returns-over-time', [AnalyticsController::class, 'returnsOverTime']);
        Route::get('/returns-by-reason', [AnalyticsController::class, 'returnsByReason']);
        Route::get('/returns-by-product', [AnalyticsController::class, 'returnsByProduct']);
        Route::get('/returns-by-customer', [AnalyticsController::class, 'returnsByCustomer']);
        Route::get('/financial-impact', [AnalyticsController::class, 'financialImpact']);
        Route::get('/return-funnel', [AnalyticsController::class, 'returnFunnel']);
    });



/*
|--------------------------------------------------------------------------
| Ticket Chat
|--------------------------------------------------------------------------
*/





Route::middleware('auth:api')
    ->prefix('chats')
    ->controller(ChatController::class)
    ->group(function (): void {
        // Open or retrieve a chat for a support ticket
        Route::post('/tickets/{ticketId}', 'openForTicket')->name('api.chats.open');

        // Retrieve chat messages
        Route::get('/{chatId}/messages', 'indexMessages')->name('api.chats.messages.index');

        // Send a message
        Route::post('/{chatId}/messages', 'storeMessage')->name('api.chats.messages.store');

        // Mark messages as read
        Route::post('/{chatId}/read', 'markAsRead')->name('api.chats.read');

        // Update a message
        Route::patch('/{chatId}/messages/{messageId}', 'updateMessage')->name('api.chats.messages.update');

        // Delete a message
        Route::delete('/{chatId}/messages/{messageId}', 'destroyMessage')->name('api.chats.messages.destroy');
    });

/* type: support
|--------------------------------------------------------------------------
| Support Tickets
|--------------------------------------------------------------------------
*/

Route::middleware('auth:api')->group(function (): void {

    // Active support agents. Owner only.
    Route::get('/support-agents', [SupportAgentController::class, 'index'])->name('api.support-agents.index');

    // Assign or unassign an agent.
    Route::patch('/support/{support}/assign', [SupportTicketWorkflowController::class, 'assign'])->name('api.support.assign');

    // Change ticket status.
    Route::patch('/support/{support}/status', [SupportTicketWorkflowController::class, 'updateStatus'])->name('api.support.status');

    // Close ticket.
    Route::patch('/support/{support}/close', [SupportTicketWorkflowController::class, 'close'])->name('api.support.close');
    Route::patch('/support-tickets/{support}/details',[SupportTicketWorkflowController::class, 'updateDetails']);


    // Get Attachment for a support ticket.
    Route::get('support/{support}/attachments', [SupportTicketAttachmentController::class, 'index']);


    // Existing CRUD endpoints.
    Route::apiResource('support', SupportTicketController::class);
});

Route::middleware('auth:api')->group(function (): void {

    // FAQs
    Route::get('/faqs', [FaqController::class, 'index']);

    // Contact Channels
    Route::get('/contact-channels', [ContactChannelController::class, 'index']);


    // Contact Messages
    Route::post('/contact-messages', [ContactMessageController::class, 'store']);
    Route::get('/contact-messages/categories', [ContactMessageController::class, 'getCategories']);
});
