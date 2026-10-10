<?php

namespace App\Notifications;

use App\Notifications\Channels\FcmChannel;
use App\Notifications\Channels\InAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewMessageNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $subject,
        public string $senderName,
        public string $messageSnippet,
        public string $actionUrl
    ) {
    }

    public function via(object $notifiable): array
    {
        return [InAppChannel::class, 'mail', FcmChannel::class];
    }

    public function toInApp(object $notifiable): array
    {
        return [
            'event_type' => 'new_message',
            'title'      => 'New Message: ' . $this->subject,
            'body'       => "Message from {$this->senderName}: \"{$this->messageSnippet}\"",
            'action_url' => $this->actionUrl,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("New Message: {$this->subject}")
            ->greeting("Hello {$notifiable->name},")
            ->line("You received a new message regarding {$this->subject}:")
            ->line("\"{$this->messageSnippet}\"")
            ->action('Reply to Message', url($this->actionUrl))
            ->line('Replying promptly helps keep your seller response rating high.');
    }
}
