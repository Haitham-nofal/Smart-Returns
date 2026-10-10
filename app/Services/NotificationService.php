<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\Notification;
use App\Models\SellerUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class NotificationService
{
    public function getPaginated(SellerUser $user, int $perPage = 10): LengthAwarePaginator
    {
        return $user->notifications()->latest()->paginate($perPage);
    }

    public function getUnreadCount(SellerUser $user): int
    {
        return $user->notifications()->whereNull('read_at')->count();
    }

    public function markAsRead(Notification $notification): Notification
    {
        $notification->update(['read_at' => now()]);

        return $notification;
    }

    public function markAllAsRead(SellerUser $user): int
    {
        return $user->notifications()->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function delete(Notification $notification): bool
    {
        return (bool) $notification->delete();
    }

    public function registerDeviceToken(SellerUser $user, string $token, ?string $deviceType = 'web'): DeviceToken
    {
        return DeviceToken::updateOrCreate(
            ['token' => $token],
            [
                'seller_user_id' => $user->id,
                'device_type'    => $deviceType ?? 'web',
            ]
        );
    }

    public function removeDeviceToken(SellerUser $user, string $token): bool
    {
        return (bool) DeviceToken::where('token', $token)
            ->where('seller_user_id', $user->id)
            ->delete();
    }
}
