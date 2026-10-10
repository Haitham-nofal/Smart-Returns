<?php

namespace App\Notifications;

use App\Notifications\Channels\FcmChannel;
use App\Notifications\Channels\InAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProductStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $productName,
        public string $status,
        public ?string $reason = null,
        public ?int $productId = null
    ) {
    }

    public function via(object $notifiable): array
    {
        return [InAppChannel::class, 'mail', FcmChannel::class];
    }

    public function toInApp(object $notifiable): array
    {
        $isApproved = strtolower($this->status) === 'approved';

        return [
            'event_type' => 'product_approval_rejection',
            'title'      => $isApproved ? 'Product Approved' : 'Product Rejected',
            'body'       => $isApproved
                ? "Your product listing '{$this->productName}' has been approved by the marketplace."
                : "Your product listing '{$this->productName}' was rejected. Reason: " . ($this->reason ?? 'Did not meet catalog standards'),
            'action_url' => $this->productId ? "/catalog/products/{$this->productId}" : "/catalog/products",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isApproved = strtolower($this->status) === 'approved';

        $mail = (new MailMessage)
            ->subject($isApproved ? "Product Approved: {$this->productName}" : "Product Rejected: {$this->productName}")
            ->greeting("Hello {$notifiable->name},");

        if ($isApproved) {
            $mail->line("Great news! Your product '{$this->productName}' has been approved and is now live on the marketplace.")
                ->action('View Live Product', url($this->productId ? "/catalog/products/{$this->productId}" : "/catalog/products"));
        } else {
            $mail->error()
                ->line("Your product listing '{$this->productName}' was not approved.")
                ->line("Reason: " . ($this->reason ?? 'Did not meet listing guidelines'))
                ->action('Edit Product Listing', url($this->productId ? "/catalog/products/{$this->productId}/edit" : "/catalog/products"))
                ->line('Please update the required information and resubmit for review.');
        }

        return $mail;
    }
}
