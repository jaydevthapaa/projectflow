<?php

namespace App\Listeners;

use App\Events\TaskApproved;
use App\Events\TaskChangesRequested;
use App\Events\TaskCommentAdded;
use App\Events\TaskSubmitted;
use App\Events\UserMentioned;
use App\Services\ActivityLogger;

class RecordDomainActivity
{
    public function __construct(private readonly ActivityLogger $logger)
    {
    }

    public function handle(object $event): void
    {
        if ($event instanceof TaskSubmitted) {
            $submission = $event->submission;
            $task = $submission->task;
            $actor = $submission->submittedBy;

            $this->logger->record(
                $actor,
                'task.submitted_for_review',
                $submission,
                [
                    'task_id' => $submission->task_id,
                    'submitted_by' => $submission->submitted_by,
                    'submitted_at' => $submission->submitted_at?->toIso8601String(),
                ],
                ($actor?->name ?? 'A user').' submitted '.($task?->activityLogLabel() ?? 'Task #'.$submission->task_id).' for review.'
            );

            return;
        }

        if ($event instanceof TaskApproved || $event instanceof TaskChangesRequested) {
            $approval = $event->approval;
            $submission = $approval->taskSubmission;
            $task = $submission?->task;
            $actor = $approval->reviewer;
            $approved = $event instanceof TaskApproved;
            $verb = $approved ? 'approved' : 'requested changes for';

            $this->logger->record(
                $actor,
                $approved ? 'approval.approved' : 'approval.changes_requested',
                $approval,
                [
                    'task_id' => $task?->getKey(),
                    'submission_id' => $approval->task_submission_id,
                    'decision' => $approval->decision?->value ?? (string) $approval->getRawOriginal('decision'),
                    'comment' => $approval->comment,
                    'reviewed_at' => $approval->reviewed_at?->toIso8601String(),
                ],
                ($actor?->name ?? 'A reviewer').' '.$verb.' '.($task?->activityLogLabel() ?? 'the submitted task').'.'
            );

            return;
        }

        if ($event instanceof TaskCommentAdded) {
            $comment = $event->comment;
            $task = $comment->task;
            $actor = $comment->user;

            $this->logger->record(
                $actor,
                'task.comment_added',
                $comment,
                [
                    'task_id' => $comment->task_id,
                    'mentioned_user_ids' => array_values(array_map('intval', $event->mentionedUserIds)),
                ],
                ($actor?->name ?? 'A user').' commented on '.($task?->activityLogLabel() ?? 'Task #'.$comment->task_id).'.'
            );

            return;
        }

        if ($event instanceof UserMentioned) {
            $comment = $event->comment;
            $task = $comment->task;
            $mentioned = $event->mentionedUser;
            $actor = $event->mentionedBy;

            $this->logger->record(
                $actor,
                'user.mentioned',
                $mentioned,
                [
                    'task_id' => $task?->getKey(),
                    'comment_id' => $comment->getKey(),
                    'mentioned_user_id' => $mentioned->getKey(),
                ],
                $actor->name.' mentioned '.$mentioned->name.' in '.($task?->activityLogLabel() ?? 'a task').'.'
            );
        }
    }
}
