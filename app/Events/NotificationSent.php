<?php

namespace App\Events;

use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NotificationSent implements ShouldBroadcast
{
  use Dispatchable, InteractsWithSockets, SerializesModels;

  public function __construct(public Notification $notification)
  {
  }

  public function broadcastOn(): array
  {
    return [
      new PrivateChannel('notifications.' . $this->notification->seller_user_id),
    ];
  }

  public function broadcastWith(): array
  {
    return (new NotificationResource($this->notification))->resolve();
  }
}
