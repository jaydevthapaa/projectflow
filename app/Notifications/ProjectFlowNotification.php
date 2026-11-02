<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProjectFlowNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $eventKey,
        public readonly string $title,
        public readonly string $message,
        public readonly string $url,
        public readonly array $context = []
    ) {
        $this->onQueue('default');
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject($this->title)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->message)
            ->action('Open ProjectFlow', $this->url)
            ->line('You received this message because of activity in a ProjectFlow project.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->eventKey,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            ...$this->context,
        ];
    }
}
