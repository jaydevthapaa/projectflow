
<?php

use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('preserves separate submissions and their approval histories', function () {
    $task = Task::factory()->create();

    $submitter = User::factory()->create();
    $reviewer = User::factory()->create();

    $firstSubmission = TaskSubmission::factory()->create([
        'task_id' => $task->id,
        'submitted_by' => $submitter->id,
        'notes' => 'First submission',
    ]);

    $secondSubmission = TaskSubmission::factory()->create([
        'task_id' => $task->id,
        'submitted_by' => $submitter->id,
        'notes' => 'Resubmission after changes',
    ]);

    $firstApproval = Approval::factory()
        ->changesRequested()
        ->create([
            'task_submission_id' => $firstSubmission->id,
            'reviewer_id' => $reviewer->id,
        ]);

    $secondApproval = Approval::factory()
        ->approved()
        ->create([
            'task_submission_id' => $secondSubmission->id,
            'reviewer_id' => $reviewer->id,
        ]);

    expect($task->submissions()->count())->toBe(2)
        ->and($firstSubmission->approvals()->count())->toBe(1)
        ->and($secondSubmission->approvals()->count())->toBe(1)
        ->and($firstSubmission->approvals->first()->is($firstApproval))->toBeTrue()
        ->and($secondSubmission->approvals->first()->is($secondApproval))->toBeTrue();
});

it('supports attachments on all four supported model types', function () {
    $project = Project::factory()->create();

    $task = Task::factory()
        ->for($project)
        ->create();

    $comment = TaskComment::factory()->create([
        'task_id' => $task->id,
    ]);

    $submission = TaskSubmission::factory()->create([
        'task_id' => $task->id,
    ]);

    $uploader = User::factory()->create();

    $attachmentAttributes = [
        'uploaded_by' => $uploader->id,
        'path' => 'attachments/test-file.pdf',
        'disk' => 'public',
    ];

    $projectAttachment = $project->attachments()->create(
        $attachmentAttributes
    );

    $taskAttachment = $task->attachments()->create(
        $attachmentAttributes
    );

    $commentAttachment = $comment->attachments()->create(
        $attachmentAttributes
    );

    $submissionAttachment = $submission->attachments()->create(
        $attachmentAttributes
    );

    expect($projectAttachment->fresh()->attachable->is($project))->toBeTrue()
        ->and($taskAttachment->fresh()->attachable->is($task))->toBeTrue()
        ->and($commentAttachment->fresh()->attachable->is($comment))->toBeTrue()
        ->and($submissionAttachment->fresh()->attachable->is($submission))->toBeTrue();
});

it('stores activity log properties as JSON and resolves its subject', function () {
    $task = Task::factory()->create();
    $user = User::factory()->create();

    $properties = [
        'old_status' => 'assigned',
        'new_status' => 'in_progress',
        'source' => 'workflow_test',
    ];

    $activity = ActivityLog::factory()->create([
        'user_id' => $user->id,
        'action' => 'task.status_changed',
        'subject_type' => Task::class,
        'subject_id' => $task->id,
        'properties' => $properties,
    ]);

    $activity = $activity->fresh();

    expect($activity->properties)->toBe($properties)
        ->and($activity->user->is($user))->toBeTrue()
        ->and($activity->subject->is($task))->toBeTrue();
});
