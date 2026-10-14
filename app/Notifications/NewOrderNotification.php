<?php

namespace App\Notifications;

use App\Notifications\Channels\FcmChannel;
use App\Notifications\Channels\InAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewOrderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int|string $orderId,
        public float|int $totalAmount,
        public int $itemCount = 1
    ) {
    }

    public function via(object $notifiable): array
    {
        return [InAppChannel::class, 'mail', FcmChannel::class];
    }

    public function toInApp(object $notifiable): array
    {
        return [
            'event_type' => 'new_order',
            'title'      => 'New Order Received',
            'body'       => "New order #{$this->orderId} received for {$this->itemCount} item(s). Total: EGP " . number_format($this->totalAmount, 2),
            'action_url' => "/orders/{$this->orderId}",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("New Order #{$this->orderId} Received!")
            ->greeting("Hello {$notifiable->name},")
            ->line("Congratulations! You received a new order on the marketplace.")
            ->line("Order ID: #{$this->orderId}")
            ->line("Items: {$this->itemCount}")
            ->line("Total Amount: EGP " . number_format($this->totalAmount, 2))
            ->action('View Order Details', url("/orders/{$this->orderId}"))
            ->line('Please prepare and dispatch the items according to your shipping SLA.');
    }
}
