<?php

namespace App\Notifications;

use App\Models\Refund;
use App\Notifications\Channels\FcmChannel;
use App\Notifications\Channels\InAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RefundUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Refund $refund)
    {
    }

    public function via(object $notifiable): array
    {
        return [InAppChannel::class, 'mail', FcmChannel::class];
    }

    public function toInApp(object $notifiable): array
    {
        $isCompleted = ($this->refund->status === 'completed');

        return [
            'event_type' => 'refund_update',
            'title'      => $isCompleted ? 'Refund Completed Successfully' : 'Refund Failed - Action Needed',
            'body'       => $isCompleted
                ? "Refund of EGP {$this->refund->refund_amount} for Order #{$this->refund->order_id} has been completed."
                : "Refund attempt failed for Order #{$this->refund->order_id}. Error: " . ($this->refund->failure_reason ?? 'Payment gateway error'),
            'action_url' => $isCompleted ? "/refunds/{$this->refund->id}" : "/refunds?status=failed",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isCompleted = ($this->refund->status === 'completed');

        $mail = (new MailMessage)
            ->subject($isCompleted ? "Refund Completed: Order #{$this->refund->order_id}" : "Urgent: Refund Failed for Order #{$this->refund->order_id}")
            ->greeting("Hello {$notifiable->name},");

        if ($isCompleted) {
            $mail->line("The refund for Order #{$this->refund->order_id} has been processed successfully.")
                ->line("Refund Amount: EGP {$this->refund->refund_amount}")
                ->action('View Refund Details', url("/refunds/{$this->refund->id}"));
        } else {
            $mail->error()
                ->line("The payment gateway failed to process the refund for Order #{$this->refund->order_id}.")
                ->line("Failure Reason: " . ($this->refund->failure_reason ?? 'Unknown payment error'))
                ->line("Retries Count: {$this->refund->retries_count}/3")
                ->action('Retry Refund Now', url("/refunds?status=failed"))
                ->line('Please review and retry the refund immediately to avoid auto-escalation to marketplace support.');
        }

        return $mail;
    }
}
