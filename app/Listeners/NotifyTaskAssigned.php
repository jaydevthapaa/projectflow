<?php

namespace App\Listeners;

use App\Events\TaskAssigned;

class NotifyTaskAssigned extends QueuedWorkflowListener
{
    public function handle(TaskAssigned $event): void
    {
        if ($event->assignee->is($event->assignedBy)) {
            return;
        }

        $task = $event->task;
        $this->send(
            $event->assignee,
            'task_assigned',
            'A task has been assigned to you',
            'You were assigned to "'.$task->title.'" in '.$task->project->name.'.',
            route('tasks.show', $task),
            ['task_id' => $task->getKey(), 'project_id' => $task->project_id]
        );
    }
}
