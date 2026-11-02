<?php

namespace App\Services;

use App\Enums\ApprovalDecision;
use App\Enums\TaskStatus;
use App\Events\TaskApproved;
use App\Events\TaskChangesRequested;
use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ApprovalService
{
    public function __construct(
        private readonly TaskStatusService $taskStatusService
    ) {
    }

    public function approve(
        TaskSubmission $submission,
        User $reviewer,
        ?string $comment = null
    ): Approval {
        return $this->decide(
            $submission,
            $reviewer,
            ApprovalDecision::Approved,
            $comment
        );
    }

    public function requestChanges(
        TaskSubmission $submission,
        User $reviewer,
        string $comment
    ): Approval {
        if (blank(trim($comment))) {
            throw ValidationException::withMessages([
                'comment' => 'A comment is required when requesting changes.',
            ]);
        }

        return $this->decide(
            $submission,
            $reviewer,
            ApprovalDecision::ChangesRequested,
            $comment
        );
    }

    private function decide(
        TaskSubmission $submission,
        User $reviewer,
        ApprovalDecision $decision,
        ?string $comment
    ): Approval {
        $approval = DB::transaction(function () use (
            $submission,
            $reviewer,
            $decision,
            $comment
        ): Approval {
            $lockedSubmission = TaskSubmission::query()
                ->lockForUpdate()
                ->findOrFail($submission->getKey());

            $lockedTask = Task::query()
                ->lockForUpdate()
                ->findOrFail($lockedSubmission->task_id);

            $lockedSubmission->setRelation('task', $lockedTask);
            $lockedTask->load(['project', 'assignees']);

            Gate::forUser($reviewer)->authorize('review', $lockedSubmission);

            if ($lockedTask->status !== TaskStatus::UnderReview) {
                throw ValidationException::withMessages([
                    'submission' => 'This task is no longer awaiting review.',
                ]);
            }

            if ($lockedSubmission->approvals()->exists()) {
                throw ValidationException::withMessages([
                    'submission' => 'This submission has already been reviewed.',
                ]);
            }

            $approval = $lockedSubmission->approvals()->create([
                'reviewer_id' => $reviewer->getKey(),
                'decision' => $decision,
                'comment' => $comment === null ? null : trim($comment),
                'reviewed_at' => now(),
            ]);

            $nextStatus = $decision === ApprovalDecision::Approved
                ? TaskStatus::Completed
                : TaskStatus::ChangesRequired;

            $this->taskStatusService->changeStatus(
                $lockedTask,
                $nextStatus,
                $reviewer
            );

            ActivityLog::create([
                'user_id' => $reviewer->getKey(),
                'action' => $decision === ApprovalDecision::Approved
                    ? 'task.submission_approved'
                    : 'task.submission_changes_requested',
                'subject_type' => Task::class,
                'subject_id' => $lockedTask->getKey(),
                'properties' => [
                    'submission_id' => $lockedSubmission->getKey(),
                    'approval_id' => $approval->getKey(),
                    'decision' => $decision->value,
                    'comment' => $comment,
                ],
            ]);

            return $approval->load([
                'reviewer',
                'taskSubmission.submittedBy',
                'taskSubmission.task.project.manager',
            ]);
        });

        if ($decision === ApprovalDecision::Approved) {
            TaskApproved::dispatch($approval);
        } else {
            TaskChangesRequested::dispatch($approval);
        }

        return $approval;
    }
}
