<?php

namespace App\Listeners;

use App\Models\User;
use App\Notifications\ProjectFlowNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

abstract class QueuedWorkflowListener implements ShouldQueue
{
    use Queueable;

    protected function send(
        ?User $recipient,
        string $eventKey,
        string $title,
        string $message,
        string $url,
        array $context = []
    ): void {
        if (! $recipient || ! $recipient->is_active) {
            return;
        }

        $recipient->notify(new ProjectFlowNotification(
            $eventKey,
            $title,
            $message,
            $url,
            $context
        ));
    }
}
