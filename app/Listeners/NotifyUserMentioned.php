<?php

namespace App\Listeners;

use App\Events\UserMentioned;

class NotifyUserMentioned extends QueuedWorkflowListener
{
    public function handle(UserMentioned $event): void
    {
        if ($event->mentionedUser->is($event->mentionedBy)) {
            return;
        }

        $task = $event->comment->task;
        $this->send(
            $event->mentionedUser,
            'user_mentioned',
            'You were mentioned in a task comment',
            $event->mentionedBy->name.' mentioned you on "'.$task->title.'".',
            route('tasks.show', $task).'#comments',
            [
                'task_id' => $task->getKey(),
                'project_id' => $task->project_id,
                'comment_id' => $event->comment->getKey(),
            ]
        );
    }
}
