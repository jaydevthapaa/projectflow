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
     * Change task status and record its history and activity.
     */
    public function changeStatus(
        Task $task,
        TaskStatus $newStatus,
        ?User $actor = null
    ): Task {
        return DB::transaction(function () use (
            $task,
            $newStatus,
            $actor
        ): Task {
            $lockedTask = Task::query()
                ->lockForUpdate()
                ->findOrFail($task->getKey());

            $oldStatus = $lockedTask->status;

            // Do not create duplicate records for an unchanged status.
            if ($oldStatus === $newStatus) {
                return $lockedTask;
            }

            // Validate the requested transition before changing anything.
            $allowedStatuses = match ($oldStatus) {
                TaskStatus::Backlog => [
                    TaskStatus::Assigned,
                ],

                TaskStatus::Assigned => [
                    TaskStatus::InProgress,
                ],

                TaskStatus::InProgress => [
                    TaskStatus::UnderReview,
                ],

                TaskStatus::UnderReview => [
                    TaskStatus::Completed,
                    TaskStatus::ChangesRequired,
                ],

                TaskStatus::ChangesRequired => [
                    TaskStatus::InProgress,
                ],

                TaskStatus::Completed => [],
            };

            if (! in_array($newStatus, $allowedStatuses, true)) {
                throw new InvalidTaskStatusTransition(
                    $oldStatus,
                    $newStatus
                );
            }

            // Update completion timestamp.
            $lockedTask->completed_at =
                $newStatus === TaskStatus::Completed
                ? ($lockedTask->completed_at ?? now())
                : null;

            $lockedTask->status = $newStatus;
            $lockedTask->save();

            // Record status history.
            TaskStatusHistory::create([
                'task_id' => $lockedTask->id,
                'changed_by' => $actor?->id,
                'from_status' => $oldStatus->value,
                'to_status' => $newStatus->value,
            ]);

            // Record general activity.
            ActivityLog::create([
                'user_id' => $actor?->id,
                'action' => 'task.status_changed',
                'subject_type' => Task::class,
                'subject_id' => $lockedTask->id,
                'properties' => [
                    'from_status' => $oldStatus->value,
                    'to_status' => $newStatus->value,
                ],
            ]);

            return $lockedTask->refresh();
        });
    }
}
