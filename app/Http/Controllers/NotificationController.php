<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterDeviceTokenRequest;
use App\Http\Requests\RemoveDeviceTokenRequest;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use App\Services\NotificationService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NotificationController extends Controller
{
    use ApiResponse;

    public function __construct(protected NotificationService $notificationService)
    {
    }

    public function index(Request $request)
    {
        $perPage = max(1, min((int) $request->query('per_page', 10), 40));
        $notifications = $this->notificationService->getPaginated(auth('api')->user(), $perPage);

        return $this->paginatedResponse(
            data: NotificationResource::collection($notifications),
            paginator: $notifications,
            message: 'Notifications retrieved successfully'
        );
    }

    public function unreadCount()
    {
        $count = $this->notificationService->getUnreadCount(auth('api')->user());

        return $this->successResponse(['unread_count' => $count]);
    }

    public function read(Notification $notification)
    {
        Gate::forUser(auth('api')->user())->authorize('read', $notification);

        $notification = $this->notificationService->markAsRead($notification);

        return $this->successResponse(
            new NotificationResource($notification),
            'Notification marked as read'
        );
    }

    public function readAll()
    {
        $updated = $this->notificationService->markAllAsRead(auth('api')->user());

        if (! $updated) {
            return $this->errorResponse('No notifications to read', null, 404);
        }

        return $this->successResponse(null, 'All notifications marked as read');
    }

    public function destroy(Notification $notification)
    {
        Gate::forUser(auth('api')->user())->authorize('delete', $notification);

        $this->notificationService->delete($notification);

        return $this->successResponse(null, 'Notification deleted', 201);
    }

    public function registerDeviceToken(RegisterDeviceTokenRequest $request)
    {
        $deviceToken = $this->notificationService->registerDeviceToken(
            auth('api')->user(),
            $request->validated('token'),
            $request->validated('device_type', 'web')
        );

        return $this->successResponse([
            'token'       => $deviceToken->token,
            'device_type' => $deviceToken->device_type,
        ], 'Device token registered successfully', 201);
    }

    public function removeDeviceToken(RemoveDeviceTokenRequest $request)
    {
        $deleted = $this->notificationService->removeDeviceToken(auth('api')->user(), $request->validated('token'));

        if (! $deleted) {
            return $this->errorResponse('Device token not found', null, 404);
        }

        return $this->successResponse(null, 'Device token removed successfully');
    }
}
