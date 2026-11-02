<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Events\TaskSubmitted;
use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SubmissionService
{
    public function __construct(
        private readonly TaskStatusService $taskStatusService
    ) {
    }

    /**
     * Submit a task for review. A new TaskSubmission is created for every
     * submission/resubmission; previous submissions and decisions are retained.
     */
    public function submit(Task $task, User $submitter, string $notes): TaskSubmission
    {
        if (blank(trim($notes))) {
            throw ValidationException::withMessages([
                'notes' => 'Add submission notes before sending the task for review.',
            ]);
        }

        $submission = DB::transaction(function () use ($task, $submitter, $notes): TaskSubmission {
            $lockedTask = Task::query()
                ->lockForUpdate()
                ->findOrFail($task->getKey());

            Gate::forUser($submitter)->authorize('submit', $lockedTask);

            if ($lockedTask->status !== TaskStatus::InProgress) {
                throw ValidationException::withMessages([
                    'submission' => 'Move the task to In Progress before submitting it for review.',
                ]);
            }

            $submission = $lockedTask->submissions()->create([
                'submitted_by' => $submitter->getKey(),
                'notes' => trim($notes),
                'submitted_at' => now(),
            ]);

            $this->taskStatusService->changeStatus(
                $lockedTask,
                TaskStatus::UnderReview,
                $submitter
            );

            ActivityLog::create([
                'user_id' => $submitter->getKey(),
                'action' => 'task.submitted_for_review',
                'subject_type' => Task::class,
                'subject_id' => $lockedTask->getKey(),
                'properties' => [
                    'submission_id' => $submission->getKey(),
                ],
            ]);

            return $submission->load(['submittedBy', 'task.project.manager']);
        });

        TaskSubmitted::dispatch($submission);

        return $submission;
    }
}
