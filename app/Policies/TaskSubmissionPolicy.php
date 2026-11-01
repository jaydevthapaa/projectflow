<?php

namespace App\Policies;

use App\Enums\TaskStatus;
use App\Models\TaskSubmission;
use App\Models\User;

class TaskSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active
            && $user->hasAnyRole(['Super Admin', 'Manager'])
            && $user->can('review task submissions');
    }

    public function view(User $user, TaskSubmission $submission): bool
    {
        return $submission->task !== null
            && $user->can('view', $submission->task);
    }

    /**
     * Only the project's manager (Team Lead) or a Super Admin may review.
     * A submitter or current assignee may never review their own work.
     */
    public function review(User $user, TaskSubmission $submission): bool
    {
        if (! $user->is_active || ! $user->can('review task submissions')) {
            return false;
        }

        $submission->loadMissing(['task.project', 'task.assignees']);
        $task = $submission->task;

        if (
            ! $task
            || $task->status !== TaskStatus::UnderReview
            || $submission->approvals()->exists()
        ) {
            return false;
        }

        $isSubmitter = (int) $submission->submitted_by === (int) $user->getKey();
        $isAssignee = $task->assignees->contains(
            fn (User $assignee): bool => (int) $assignee->getKey() === (int) $user->getKey()
        );

        if ($isSubmitter || $isAssignee) {
            return false;
        }

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        return $user->hasRole('Manager')
            && (int) $task->project?->manager_id === (int) $user->getKey();
    }
}
