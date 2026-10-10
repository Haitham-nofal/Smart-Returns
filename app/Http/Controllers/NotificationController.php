<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificationResource;
use App\Models\DeviceToken;
use App\Models\Notification;
use App\Models\SellerUser;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NotificationController extends Controller
{
  use ApiResponse;

  public function index(Request $request)
  {
    $user = SellerUser::find(1);

    $perPage = max(1, min((int) $request->query('per_page', 10), 40));

    $notifications = $user->notifications()->latest()->paginate($perPage);

    return $this->paginatedResponse(
      $notifications,
      NotificationResource::class,
      'notifications',
      'Notifications retrieved successfully'
    );
  }

  public function unreadCount()
  {
    $user = SellerUser::find(1);

    $notificationsCount = $user->notifications->whereNull('read_at')->count();

    return $this->successResponse(['unread_count' => $notificationsCount]);
  }

  public function read(Notification $notification)
  {
    
    $user = SellerUser::find(1);

    Gate::forUser($user)->authorize('read', $notification);
    
    $notification->update([
      'read_at' => now()
    ]);
    
    return $this->successResponse(
      new NotificationResource($notification),
      'Notification marked as read'
    );
  }
  
  public function readAll()
  {
    
    $user = SellerUser::find(1);
    
    $unreadNotifications = $user->notifications()->whereNull('read_at')->update([
      'read_at' => now()
    ]);
    
    if (! $unreadNotifications) {
      return $this->errorResponse('No notifications to read', null, 404);
    };
    
    return $this->successResponse(null, 'All notifications marked as read');
  }
  
  public function destroy(Notification $notification)
  {
    $user = SellerUser::find(1);

    Gate::forUser($user)->authorize('delete', $notification);

    $notification->delete();

    return $this->successResponse(null, 'Notification deleted', 201);
  }

  public function registerDeviceToken(Request $request)
  {
    $validated = $request->validate([
      'token'       => 'required|string|max:500',
      'device_type' => 'nullable|string|in:web,android,ios',
    ]);

    $user = $request->user() ?? SellerUser::find(1);

    $deviceToken = DeviceToken::updateOrCreate(
      ['token' => $validated['token']],
      [
        'seller_user_id' => $user->id,
        'device_type'    => $validated['device_type'] ?? 'web',
      ]
    );

    return $this->successResponse([
      'token'       => $deviceToken->token,
      'device_type' => $deviceToken->device_type,
    ], 'Device token registered successfully', 201);
  }

  public function removeDeviceToken(Request $request)
  {
    $validated = $request->validate([
      'token' => 'required|string',
    ]);

    $user = $request->user() ?? SellerUser::find(1);

    $deleted = DeviceToken::where('token', $validated['token'])
      ->where('seller_user_id', $user->id)
      ->delete();

    if (! $deleted) {
      return $this->errorResponse('Device token not found', null, 404);
    }

    return $this->successResponse(null, 'Device token removed successfully');
  }
}
