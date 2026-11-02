<?php

namespace App\Listeners;

use App\Events\TaskDeadlineApproaching;

class NotifyTaskDeadlineApproaching extends QueuedWorkflowListener
{
    public function handle(TaskDeadlineApproaching $event): void
    {
        $this->send(
            $event->recipient,
            'task_deadline_approaching',
            'Task deadline approaching',
            '"'.$event->task->title.'" is due on '.\Illuminate\Support\Carbon::parse($event->deadlineDate)->format('M d, Y').'.',
            route('tasks.show', $event->task),
            [
                'task_id' => $event->task->getKey(),
                'project_id' => $event->task->project_id,
                'deadline' => $event->deadlineDate,
            ]
        );
    }
}
