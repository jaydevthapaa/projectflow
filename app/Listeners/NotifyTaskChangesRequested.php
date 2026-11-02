<?php

namespace App\Listeners;

use App\Events\TaskChangesRequested;

class NotifyTaskChangesRequested extends QueuedWorkflowListener
{
    public function handle(TaskChangesRequested $event): void
    {
        $approval = $event->approval;
        $submission = $approval->taskSubmission;
        $task = $submission->task;

        $this->send(
            $submission->submittedBy,
            'task_changes_requested',
            'Changes were requested on your task',
            'The reviewer requested changes to "'.$task->title.'". '.($approval->comment ?? ''),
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
