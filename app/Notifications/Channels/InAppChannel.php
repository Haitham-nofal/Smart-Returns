<?php

namespace App\Notifications\Channels;

use App\Events\NotificationSent;
use App\Models\Notification as NotificationModel;

class InAppChannel
{
    public function send(object $notifiable, object $notification): ?NotificationModel
    {
        if (! method_exists($notification, 'toInApp')) {
            return null;
        }

        $data = $notification->toInApp($notifiable);

        $dbNotification = NotificationModel::create([
            'seller_user_id' => $notifiable->id,
            'title'          => $data['title'],
            'body'           => $data['body'],
            'event_type'     => $data['event_type'],
            'action_url'     => $data['action_url'] ?? null,
        ]);

        broadcast(new NotificationSent($dbNotification));

        return $dbNotification;
    }
}
