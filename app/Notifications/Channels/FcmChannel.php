<?php

namespace App\Notifications\Channels;

use App\Services\FcmService;

class FcmChannel
{
    public function __construct(protected FcmService $fcmService)
    {
    }

    public function send(object $notifiable, object $notification): ?array
    {
        if (! method_exists($notifiable, 'deviceTokens')) {
            return null;
        }

        $tokens = $notifiable->deviceTokens()->pluck('token')->toArray();

        if (empty($tokens)) {
            return null;
        }

        if (method_exists($notification, 'toFcm')) {
            $payload = $notification->toFcm($notifiable);
        } elseif (method_exists($notification, 'toInApp')) {
            $payload = $notification->toInApp($notifiable);
        } else {
            return null;
        }

        return $this->fcmService->sendPush($tokens, $payload);
    }
}
