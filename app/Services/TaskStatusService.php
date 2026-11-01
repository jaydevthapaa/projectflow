<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Exceptions\InvalidTaskStatusTransition;
use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\TaskStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TaskStatusService
{
    /**
     * Return the workflow-approved next statuses for a current status.
     * Authorization is intentionally handled by TaskPolicy.
     *
     * @return array<int, TaskStatus>
     */
    public function allowedTransitions(TaskStatus $current): array
    {
        return match ($current) {
            TaskStatus::Backlog => [TaskStatus::Assigned],
            TaskStatus::Assigned => [TaskStatus::InProgress],
            TaskStatus::InProgress => [TaskStatus::UnderReview],
            TaskStatus::UnderReview => [
                TaskStatus::Completed,
                TaskStatus::ChangesRequired,
            ],
            TaskStatus::ChangesRequired => [TaskStatus::InProgress],
            TaskStatus::Completed => [],
        };
    }

    /**
     * Record the initial Backlog state as the first immutable history entry.
     */
    public function recordInitialStatus(Task $task, ?User $actor = null): TaskStatusHistory
    {
        return DB::transaction(function () use ($task, $actor): TaskStatusHistory {
            $existing = $task->statusHistory()->oldest('id')->first();

            if ($existing) {
                return $existing;
            }

            $status = $task->status instanceof TaskStatus
                ? $task->status
                : TaskStatus::from($task->status);

            $history = TaskStatusHistory::create([
                'task_id' => $task->getKey(),
                'changed_by' => $actor?->getKey(),
                'from_status' => null,
                'to_status' => $status->value,
            ]);

            ActivityLog::create([
                'user_id' => $actor?->getKey(),
                'action' => 'task.status_initialized',
                'subject_type' => Task::class,
                'subject_id' => $task->getKey(),
                'properties' => [
                    'from_status' => null,
                    'to_status' => $status->value,
                ],
            ]);

            return $history;
        });
    }

    /**
     * Change task status and record the actor and timestamp atomically.
     */
    public function changeStatus(
        Task $task,
        TaskStatus $newStatus,
        ?User $actor = null
    ): Task {
        return DB::transaction(function () use ($task, $newStatus, $actor): Task {
            $lockedTask = Task::query()
                ->lockForUpdate()
                ->findOrFail($task->getKey());

            $oldStatus = $lockedTask->status instanceof TaskStatus
                ? $lockedTask->status
                : TaskStatus::from($lockedTask->status);

            // Repeating the current status is a harmless no-op.
            if ($oldStatus === $newStatus) {
                return $lockedTask;
            }

            if (! in_array($newStatus, $this->allowedTransitions($oldStatus), true)) {
                throw new InvalidTaskStatusTransition($oldStatus, $newStatus);
            }

            if (
                $newStatus === TaskStatus::Assigned
                && ! $lockedTask->assignees()->exists()
            ) {
                throw new InvalidTaskStatusTransition(
                    $oldStatus,
                    $newStatus,
                    'Assign an employee before moving this task to Assigned.'
                );
            }

            $lockedTask->completed_at = $newStatus === TaskStatus::Completed
                ? ($lockedTask->completed_at ?? now())
                : null;
            $lockedTask->status = $newStatus;
            $lockedTask->save();

            TaskStatusHistory::create([
                'task_id' => $lockedTask->getKey(),
                'changed_by' => $actor?->getKey(),
                'from_status' => $oldStatus->value,
                'to_status' => $newStatus->value,
            ]);

            ActivityLog::create([
                'user_id' => $actor?->getKey(),
                'action' => 'task.status_changed',
                'subject_type' => Task::class,
                'subject_id' => $lockedTask->getKey(),
                'properties' => [
                    'from_status' => $oldStatus->value,
                    'to_status' => $newStatus->value,
                ],
            ]);

            return $lockedTask->refresh();
        });
    }
}
