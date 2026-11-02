<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Events\TaskDeadlineApproaching;
use App\Events\TaskOverdue;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TaskDeadlineNotificationService
{
    /** Notify eligible recipients once when a task deadline enters the next 24 hours. */
    public function notifyUpcoming(): int
    {
        $now = now();
        $windowEnd = $now->copy()->addHours(24);

        $tasks = Task::query()
            ->whereHas('project')
            ->whereNotNull('deadline')
            ->where('status', '!=', TaskStatus::Completed->value)
            ->whereDate('deadline', '>=', $now->toDateString())
            ->whereDate('deadline', '<=', $windowEnd->toDateString())
            ->with(['project.manager', 'assignees'])
            ->get();

        $queued = 0;

        foreach ($tasks as $task) {
            // The schema stores a DATE, not a timestamp. Treat that date as due
            // at 23:59:59 in APP_TIMEZONE when applying the 24-hour window.
            $deadlineAt = $task->deadline->copy()->endOfDay();

            if ($deadlineAt->lessThan($now) || $deadlineAt->greaterThan($windowEnd)) {
                continue;
            }

            $queued += $this->queueForRecipients($task, 'upcoming');
        }

        return $queued;
    }

    /** Notify eligible recipients once after a non-completed task passes its due date. */
    public function notifyOverdue(): int
    {
        $now = now();

        $tasks = Task::query()
            ->whereHas('project')
            ->whereNotNull('deadline')
            ->whereDate('deadline', '<', $now->toDateString())
            ->where('status', '!=', TaskStatus::Completed->value)
            ->with(['project.manager', 'assignees'])
            ->get();

        $queued = 0;

        foreach ($tasks as $task) {
            $deadlineAt = $task->deadline->copy()->endOfDay();

            if ($deadlineAt->greaterThanOrEqualTo($now)) {
                continue;
            }

            $queued += $this->queueForRecipients($task, 'overdue');
        }

        return $queued;
    }

    private function queueForRecipients(Task $task, string $type): int
    {
        $recipients = collect([$task->project->manager])
            ->concat($task->assignees)
            ->filter(fn (?User $user): bool => $user !== null && $user->is_active)
            ->unique('id')
            ->values();

        $queued = 0;
        $deadlineDate = $task->deadline->toDateString();

        foreach ($recipients as $recipient) {
            DB::transaction(function () use ($task, $recipient, $type, $deadlineDate, &$queued): void {
                $inserted = DB::table('task_deadline_reminders')->insertOrIgnore([
                    'task_id' => $task->getKey(),
                    'user_id' => $recipient->getKey(),
                    'reminder_type' => $type,
                    'deadline_date' => $deadlineDate,
                    'notified_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($inserted !== 1) {
                    return;
                }

                // The database queue is configured with after_commit=true, so
                // queued listeners are released only after the marker commits.
                if ($type === 'upcoming') {
                    TaskDeadlineApproaching::dispatch($task, $recipient, $deadlineDate);
                } else {
                    TaskOverdue::dispatch($task, $recipient, $deadlineDate);
                }

                $queued++;
            });
        }

        return $queued;
    }
}
