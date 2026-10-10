<?php

use App\Models\Notification;
use App\Models\SellerUser;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('notifications.{sellerUserId}', function (SellerUser $user, int $sellerUserId) {
    return (int) $user->id === (int) $sellerUserId;
});
