<?php

use App\Models\Notification;
use App\Models\Chat;
use App\Models\SellerUser;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('notifications.{sellerUserId}', function (SellerUser $user, int $sellerUserId) {
    return (int) $user->id === (int) $sellerUserId;
});
Broadcast::channel('chat.{chatId}', function ($user, $chatId) {
    $chat = Chat::with('ticket')->find($chatId);

    if (!$chat || !$chat->ticket) {
        return false;
    }

    // Seller can access only chats belonging to their seller account.
    if ($user instanceof SellerUser) {
        return (int) $chat->ticket->seller_id
            === (int) $user->seller_id;
    }

    // In this project's current setup, User represents Admin.
    if ($user instanceof User) {
        return true;
    }

    return false;
});
