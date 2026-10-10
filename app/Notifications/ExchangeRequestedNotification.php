<?php

namespace App\Notifications;

use App\Models\ExchangeRequest;
use App\Notifications\Channels\FcmChannel;
use App\Notifications\Channels\InAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ExchangeRequestedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ExchangeRequest $exchange)
    {
    }

    public function via(object $notifiable): array
    {
        return [InAppChannel::class, 'mail', FcmChannel::class];
    }

    public function toInApp(object $notifiable): array
    {
        return [
            'event_type' => 'exchange_request',
            'title'      => 'New Exchange Request',
            'body'       => "Buyer requested an exchange for Order #{$this->exchange->order_id}. Reason: {$this->exchange->reason}",
            'action_url' => "/exchanges/{$this->exchange->id}",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("New Exchange Request: Order #{$this->exchange->order_id}")
            ->greeting("Hello {$notifiable->name},")
            ->line("A buyer has submitted an exchange request for Order #{$this->exchange->order_id}.")
            ->line("Reason: {$this->exchange->reason}")
            ->action('Review Exchange Request', url("/exchanges/{$this->exchange->id}"))
            ->line('Please check replacement stock availability and approve or offer a refund.');
    }
}
