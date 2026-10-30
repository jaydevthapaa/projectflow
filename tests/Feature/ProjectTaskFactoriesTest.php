<?php

use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TaskAssignee;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Models\TaskStatusHistory;
use App\Models\TaskSubmission;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates projects and tasks using their factories', function () {
    $project = Project::factory()->create();

    $task = Task::factory()
        ->for($project)
        ->create();

    expect($project->manager)->not->toBeNull()
        ->and($task->project->is($project))->toBeTrue()
        ->and($task->creator)->not->toBeNull();
});

it('creates memberships assignments comments and status history', function () {
    $project = Project::factory()->create();
    $user = User::factory()->create();

    $membership = ProjectMember::factory()->create([
        'project_id' => $project->id,
        'user_id' => $user->id,
    ]);

    $task = Task::factory()
        ->for($project)
        ->create();

    $assignment = TaskAssignee::factory()->create([
        'task_id' => $task->id,
        'user_id' => $user->id,
    ]);

    $comment = TaskComment::factory()->create([
        'task_id' => $task->id,
        'user_id' => $user->id,
    ]);

    $history = TaskStatusHistory::factory()
        ->create([
            'task_id' => $task->id,
            'changed_by' => $user->id,
        ]);

    expect($membership->project->is($project))->toBeTrue()
        ->and($assignment->task->is($task))->toBeTrue()
        ->and($assignment->user->is($user))->toBeTrue()
        ->and($comment->task->is($task))->toBeTrue()
        ->and($history->task->is($task))->toBeTrue();
});

it('creates submissions and their associated approvals', function () {
    $task = Task::factory()->create();

    $submitter = User::factory()->create();
    $reviewer = User::factory()->create();

    $submission = TaskSubmission::factory()->create([
        'task_id' => $task->id,
        'submitted_by' => $submitter->id,
    ]);

    $approval = Approval::factory()
        ->approved()
        ->create([
            'task_submission_id' => $submission->id,
            'reviewer_id' => $reviewer->id,
        ]);

    expect($approval->taskSubmission->is($submission))->toBeTrue()
        ->and($approval->reviewer->is($reviewer))->toBeTrue()
        ->and($submission->task->is($task))->toBeTrue();
});

it('creates attachments time entries and activity logs', function () {
    $task = Task::factory()->create();
    $user = User::factory()->create();

    $attachment = TaskAttachment::factory()->create([
        'attachable_type' => Task::class,
        'attachable_id' => $task->id,
        'uploaded_by' => $user->id,
    ]);

    $timeEntry = TimeEntry::factory()
        ->finalized()
        ->create([
            'task_id' => $task->id,
            'user_id' => $user->id,
        ]);

    $activityLog = ActivityLog::factory()->create([
        'user_id' => $user->id,
        'subject_type' => Task::class,
        'subject_id' => $task->id,
    ]);

    expect($attachment->fresh()->attachable->is($task))->toBeTrue()
        ->and($attachment->uploader->is($user))->toBeTrue()
        ->and($timeEntry->fresh()->ended_at)->not->toBeNull()
        ->and($timeEntry->fresh()->total_minutes)->toBeGreaterThan(0)
        ->and($activityLog->fresh()->subject->is($task))->toBeTrue();
});
