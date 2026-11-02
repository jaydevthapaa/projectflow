<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskSubmission;
use App\Models\TaskAttachment;
use App\Models\TimeEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TaskActivityFeed
{
    /** @return Collection<int, ActivityLog> */
    public function forTask(Task $task): Collection
    {
        $submissionIds = $task->submissions()->pluck('id')->all();
        $approvalIds = $submissionIds === []
            ? []
            : Approval::query()->whereIn('task_submission_id', $submissionIds)->pluck('id')->all();

        $commentIds = $task->comments()->withTrashed()->pluck('id')->all();

        $attachmentQuery = TaskAttachment::query()->where(function (Builder $query) use ($task, $commentIds, $submissionIds): void {
            $query->where(function (Builder $q) use ($task): void {
                $q->where('attachable_type', $task->getMorphClass())
                    ->where('attachable_id', $task->getKey());
            });

            if ($commentIds !== []) {
                $query->orWhere(function (Builder $q) use ($commentIds): void {
                    $q->where('attachable_type', (new \App\Models\TaskComment())->getMorphClass())
                        ->whereIn('attachable_id', $commentIds);
                });
            }

            if ($submissionIds !== []) {
                $query->orWhere(function (Builder $q) use ($submissionIds): void {
                    $q->where('attachable_type', (new \App\Models\TaskSubmission())->getMorphClass())
                        ->whereIn('attachable_id', $submissionIds);
                });
            }
        });

        $attachmentIds = $attachmentQuery->pluck('id')->all();
        $timeEntryIds = $task->timeEntries()->pluck('id')->all();

        return ActivityLog::query()
            ->with('user')
            ->where(function (Builder $query) use ($task, $submissionIds, $commentIds, $approvalIds, $attachmentIds, $timeEntryIds): void {
                $query->where(function (Builder $q) use ($task): void {
                    $q->where('subject_type', $task->getMorphClass())
                        ->where('subject_id', $task->getKey());
                });

                if ($submissionIds !== []) {
                    $query->orWhere(function (Builder $q) use ($submissionIds): void {
                        $q->where('subject_type', (new TaskSubmission())->getMorphClass())
                            ->whereIn('subject_id', $submissionIds);
                    });
                }

                if ($commentIds !== []) {
                    $query->orWhere(function (Builder $q) use ($commentIds): void {
                        $q->where('subject_type', (new TaskComment())->getMorphClass())
                            ->whereIn('subject_id', $commentIds);
                    });
                }

                if ($approvalIds !== []) {
                    $query->orWhere(function (Builder $q) use ($approvalIds): void {
                        $q->where('subject_type', (new Approval())->getMorphClass())
                            ->whereIn('subject_id', $approvalIds);
                    });
                }

                if ($attachmentIds !== []) {
                    $query->orWhere(function (Builder $q) use ($attachmentIds): void {
                        $q->where('subject_type', (new TaskAttachment())->getMorphClass())
                            ->whereIn('subject_id', $attachmentIds);
                    });
                }

                if ($timeEntryIds !== []) {
                    $query->orWhere(function (Builder $q) use ($timeEntryIds): void {
                        $q->where('subject_type', (new TimeEntry())->getMorphClass())
                            ->whereIn('subject_id', $timeEntryIds);
                    });
                }

                // Mention events use the mentioned User as their polymorphic subject.
                // Include them by their task_id property so the task feed remains complete.
                $query->orWhere(function (Builder $q) use ($task): void {
                    $q->where('action', 'user.mentioned')
                        ->where('properties->task_id', $task->getKey());
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();
    }
}
