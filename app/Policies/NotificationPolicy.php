<?php

namespace App\Policies;

use App\Models\Notification;
use App\Models\SellerUser;
use Illuminate\Auth\Access\Response;

class NotificationPolicy
{
    public function read(SellerUser $user, Notification $notification): Response
    {
        return $user->id === $notification->seller_user_id
            ? Response::allow()
            : Response::deny('You are not authorized to read this notification.');
    }

    public function delete(SellerUser $user, Notification $notification): Response
    {
        return $user->id === $notification->seller_user_id
            ? Response::allow()
            : Response::deny('You are not authorized to delete this notification.');
    }
}
