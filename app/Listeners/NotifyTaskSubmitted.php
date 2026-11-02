<?php

namespace App\Listeners;

use App\Events\TaskSubmitted;

class NotifyTaskSubmitted extends QueuedWorkflowListener
{
    public function handle(TaskSubmitted $event): void
    {
        $submission = $event->submission;
        $task = $submission->task;
        $manager = $task->project->manager;

        $this->send(
            $manager,
            'task_submitted',
            'Task submitted for review',
            '"'.$task->title.'" was submitted by '.($submission->submittedBy?->name ?? 'an employee').'.',
            route('approvals.pending'),
            [
                'task_id' => $task->getKey(),
                'project_id' => $task->project_id,
                'submission_id' => $submission->getKey(),
            ]
        );
    }
}
