<?php

namespace App\Listeners;

use App\Events\TaskOverdue;

class NotifyTaskOverdue extends QueuedWorkflowListener
{
    public function handle(TaskOverdue $event): void
    {
        $this->send(
            $event->recipient,
            'task_overdue',
            'Task is overdue',
            '"'.$event->task->title.'" passed its deadline of '.\Illuminate\Support\Carbon::parse($event->deadlineDate)->format('M d, Y').'.',
            route('tasks.show', $event->task),
            [
                'task_id' => $event->task->getKey(),
                'project_id' => $event->task->project_id,
                'deadline' => $event->deadlineDate,
            ]
        );
    }
}
