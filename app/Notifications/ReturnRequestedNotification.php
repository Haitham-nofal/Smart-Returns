<?php

namespace App\Notifications;

use App\Models\ReturnRequest;
use App\Notifications\Channels\FcmChannel;
use App\Notifications\Channels\InAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReturnRequestedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ReturnRequest $returnRequest)
    {
    }

    public function via(object $notifiable): array
    {
        return [InAppChannel::class, 'mail', FcmChannel::class];
    }

    public function toInApp(object $notifiable): array
    {
        return [
            'event_type' => 'new_return_request',
            'title'      => 'New Return Request',
            'body'       => "Buyer requested a return for order #{$this->returnRequest->order_id} ({$this->returnRequest->rma_no}). Reason: " . ucfirst(str_replace('_', ' ', $this->returnRequest->reason_code ?? 'Not specified')),
            'action_url' => "/returns/{$this->returnRequest->rma_no}",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("New Return Request: {$this->returnRequest->rma_no}")
            ->greeting("Hello {$notifiable->name},")
            ->line("A new return request has been submitted for order #{$this->returnRequest->order_id}.")
            ->line("RMA Number: {$this->returnRequest->rma_no}")
            ->line("Reason: " . ucfirst(str_replace('_', ' ', $this->returnRequest->reason_code ?? 'Not specified')))
            ->action('Review Return Request', url("/returns/{$this->returnRequest->rma_no}"))
            ->line('Please review and take action within 48 hours to comply with the marketplace SLA.');
    }
}
