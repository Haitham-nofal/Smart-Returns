
<?php

use App\Models\Notification;
use App\Models\Chat;
use App\Models\SellerUser;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('notifications.{sellerUserId}', function (SellerUser $user, int $sellerUserId) {
    return (int) $user->id === (int) $sellerUserId;
});
Broadcast::channel('chat.{chatId}', function (
    SellerUser $user,
    int $chatId
) {
    $chat = Chat::with('ticket')->find($chatId);

    if (!$chat || !$chat->ticket) {
        return false;
    }

    // The owner can access every support chat. 
    if ($user->isOwner()) {
        return true;
    }

    // A seller can access chats belonging to their seller account.
    return (int) $chat->ticket->seller_id === (int) $user->seller_id;
});
