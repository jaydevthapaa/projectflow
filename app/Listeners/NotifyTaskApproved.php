<?php

namespace App\Listeners;

use App\Events\TaskApproved;

class NotifyTaskApproved extends QueuedWorkflowListener
{
    public function handle(TaskApproved $event): void
    {
        $approval = $event->approval;
        $submission = $approval->taskSubmission;
        $task = $submission->task;

        $this->send(
            $submission->submittedBy,
            'task_approved',
            'Your task submission was approved',
            'Your submission for "'.$task->title.'" was approved.',
            route('tasks.show', $task).'#review-timeline',
            [
                'task_id' => $task->getKey(),
                'project_id' => $task->project_id,
                'submission_id' => $submission->getKey(),
                'approval_id' => $approval->getKey(),
            ]
        );
    }
}
