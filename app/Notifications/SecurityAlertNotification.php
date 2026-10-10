<?php

namespace App\Notifications;

use App\Notifications\Channels\FcmChannel;
use App\Notifications\Channels\InAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SecurityAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $action,
        public string $details,
        public ?string $ipAddress = null,
        public ?string $device = null
    ) {
    }

    public function via(object $notifiable): array
    {
        return [InAppChannel::class, 'mail', FcmChannel::class];
    }

    public function toInApp(object $notifiable): array
    {
        return [
            'event_type' => 'account_security_alerts',
            'title'      => 'Security Alert: ' . $this->action,
            'body'       => $this->details . ($this->device ? " ({$this->device})" : ''),
            'action_url' => '/settings/profile',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Security Alert: {$this->action}")
            ->greeting("Hello {$notifiable->name},")
            ->line("We detected a security event on your seller account:")
            ->line("**{$this->action}**: {$this->details}");

        if ($this->ipAddress) {
            $mail->line("IP Address: {$this->ipAddress}");
        }

        if ($this->device) {
            $mail->line("Device / Browser: {$this->device}");
        }

        return $mail->action('Review Account Security', url('/settings/profile'))
            ->line('If this was not you, please change your password and contact support immediately.');
    }
}
