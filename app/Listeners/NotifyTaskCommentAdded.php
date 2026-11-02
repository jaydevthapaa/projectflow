<?php

namespace App\Listeners;

use App\Events\TaskCommentAdded;
use App\Models\User;

class NotifyTaskCommentAdded extends QueuedWorkflowListener
{
    public function handle(TaskCommentAdded $event): void
    {
        $comment = $event->comment;
        $task = $comment->task;
        $task->loadMissing(['project.manager', 'assignees']);
        $mentionedIds = array_map('intval', $event->mentionedUserIds);

        $recipients = $task->assignees
            ->concat(collect([$task->project->manager]))
            ->filter()
            ->unique('id')
            ->reject(fn (User $user) =>
                ! $user->is_active
                || $user->is($comment->user)
                || in_array((int) $user->getKey(), $mentionedIds, true)
            );

        foreach ($recipients as $recipient) {
            $this->send(
                $recipient,
                'task_comment_added',
                'New comment on a task',
                ($comment->user?->name ?? 'A project member').' commented on "'.$task->title.'".',
                route('tasks.show', $task).'#comments',
                [
                    'task_id' => $task->getKey(),
                    'project_id' => $task->project_id,
                    'comment_id' => $comment->getKey(),
                ]
            );
        }
    }
}
