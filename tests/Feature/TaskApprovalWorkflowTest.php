<?php

use App\Enums\ApprovalDecision;
use App\Enums\TaskStatus;
use App\Models\Approval;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskStatusHistory;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Services\SubmissionService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

function phase5ApprovalScenario(): array
{
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('Manager');

    $employee = User::factory()->create(['is_active' => true]);
    $employee->assignRole('Employee');

    $project = Project::factory()->create(['manager_id' => $manager->getKey()]);
    $project->members()->attach($employee->getKey());

    $task = Task::factory()->inProgress()->create([
        'project_id' => $project->getKey(),
        'created_by' => $manager->getKey(),
    ]);
    $task->assignees()->attach($employee->getKey(), [
        'assigned_by' => $manager->getKey(),
    ]);

    $submission = app(SubmissionService::class)->submit(
        $task,
        $employee,
        'First submission notes for the reviewer.'
    );

    return compact('manager', 'employee', 'project', 'task', 'submission');
}

it('allows the project manager to approve a submission and complete the task', function () {
    ['manager' => $manager, 'task' => $task, 'submission' => $submission] = phase5ApprovalScenario();

    $this->actingAs($manager)
        ->post(route('approvals.approve', $submission), [
            'comment' => 'Reviewed and verified. Approved.',
        ])
        ->assertRedirect(route('approvals.pending'));

    $approval = Approval::query()->firstOrFail();

    expect($approval->decision)->toBe(ApprovalDecision::Approved)
        ->and($approval->reviewer_id)->toBe($manager->getKey())
        ->and($approval->reviewed_at)->not->toBeNull()
        ->and($approval->comment)->toBe('Reviewed and verified. Approved.')
        ->and($task->fresh()->status)->toBe(TaskStatus::Completed)
        ->and($task->fresh()->completed_at)->not->toBeNull();

    $history = TaskStatusHistory::query()->where('task_id', $task->getKey())->latest('id')->firstOrFail();
    expect($history->from_status)->toBe(TaskStatus::UnderReview->value)
        ->and($history->to_status)->toBe(TaskStatus::Completed->value)
        ->and($history->changed_by)->toBe($manager->getKey());
});

it('requires a reviewer comment when requesting changes', function () {
    ['manager' => $manager, 'task' => $task, 'submission' => $submission] = phase5ApprovalScenario();

    $this->actingAs($manager)
        ->post(route('approvals.request-changes', $submission), ['comment' => ''])
        ->assertSessionHasErrors('comment');

    expect($task->fresh()->status)->toBe(TaskStatus::UnderReview)
        ->and(Approval::query()->count())->toBe(0);

    $this->actingAs($manager)
        ->post(route('approvals.request-changes', $submission), [
            'comment' => 'Please add the missing test results and update the notes.',
        ])
        ->assertRedirect(route('approvals.pending'));

    $approval = Approval::query()->firstOrFail();
    expect($approval->decision)->toBe(ApprovalDecision::ChangesRequested)
        ->and($approval->comment)->toBe('Please add the missing test results and update the notes.')
        ->and($approval->reviewed_at)->not->toBeNull()
        ->and($approval->reviewer_id)->toBe($manager->getKey())
        ->and($task->fresh()->status)->toBe(TaskStatus::ChangesRequired)
        ->and($task->fresh()->completed_at)->toBeNull();
});

it('prevents employees and managers of other projects from reviewing a submission', function () {
    ['manager' => $manager, 'employee' => $employee, 'submission' => $submission] = phase5ApprovalScenario();

    $otherManager = User::factory()->create(['is_active' => true]);
    $otherManager->assignRole('Manager');

    $this->actingAs($employee)
        ->post(route('approvals.approve', $submission))
        ->assertForbidden();

    $this->actingAs($otherManager)
        ->post(route('approvals.approve', $submission))
        ->assertForbidden();

    expect(Approval::query()->count())->toBe(0);
});

it('prevents a reviewer from reviewing their own submitted or assigned task', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('Super Admin');

    $project = Project::factory()->create(['manager_id' => $admin->getKey()]);
    $task = Task::factory()->underReview()->create([
        'project_id' => $project->getKey(),
        'created_by' => $admin->getKey(),
    ]);
    $task->assignees()->attach($admin->getKey(), [
        'assigned_by' => $admin->getKey(),
    ]);
    $submission = TaskSubmission::factory()->create([
        'task_id' => $task->getKey(),
        'submitted_by' => $admin->getKey(),
        'notes' => 'Submitted by the same user attempting to review.',
    ]);

    $this->actingAs($admin)
        ->post(route('approvals.approve', $submission))
        ->assertForbidden();

    expect(Approval::query()->count())->toBe(0)
        ->and($task->fresh()->status)->toBe(TaskStatus::UnderReview);
});

it('allows a super admin to review submissions across projects when they are not involved in the task', function () {
    ['employee' => $employee, 'task' => $task, 'submission' => $submission] = phase5ApprovalScenario();

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('Super Admin');

    $this->actingAs($admin)
        ->post(route('approvals.approve', $submission), [
            'comment' => 'Administrator review completed.',
        ])
        ->assertRedirect(route('approvals.pending'));

    expect($task->fresh()->status)->toBe(TaskStatus::Completed)
        ->and(Approval::query()->firstOrFail()->reviewer_id)->toBe($admin->getKey());
});

it('does not allow a submission to receive more than one approval decision', function () {
    ['manager' => $manager, 'task' => $task, 'submission' => $submission] = phase5ApprovalScenario();

    $this->actingAs($manager)->post(route('approvals.approve', $submission))->assertRedirect(route('approvals.pending'));
    $this->actingAs($manager)->post(route('approvals.approve', $submission))->assertForbidden();

    expect(Approval::query()->where('task_submission_id', $submission->getKey())->count())->toBe(1)
        ->and($task->fresh()->status)->toBe(TaskStatus::Completed);
});

it('supports a full resubmission loop before the final approval', function () {
    ['manager' => $manager, 'employee' => $employee, 'task' => $task, 'submission' => $firstSubmission] = phase5ApprovalScenario();

    // First review requests changes.
    $this->actingAs($manager)
        ->post(route('approvals.request-changes', $firstSubmission), [
            'comment' => 'Please correct the first issue.',
        ])
        ->assertRedirect(route('approvals.pending'));
    expect($task->fresh()->status)->toBe(TaskStatus::ChangesRequired);

    // Employee revises and resubmits; the second review also requests changes.
    $this->actingAs($employee)
        ->put(route('tasks.status.update', $task), ['status' => TaskStatus::InProgress->value])
        ->assertRedirect(route('tasks.show', $task));
    $this->actingAs($employee)
        ->post(route('tasks.submissions.store', $task), ['notes' => 'Second submission after the first revision.'])
        ->assertRedirect(route('tasks.show', $task).'#review-timeline');
    $secondSubmission = TaskSubmission::query()->where('id', '!=', $firstSubmission->getKey())->firstOrFail();

    $this->actingAs($manager)
        ->post(route('approvals.request-changes', $secondSubmission), [
            'comment' => 'One more correction is required.',
        ])
        ->assertRedirect(route('approvals.pending'));
    expect($task->fresh()->status)->toBe(TaskStatus::ChangesRequired);

    // Employee revises again and the third submission is approved.
    $this->actingAs($employee)
        ->put(route('tasks.status.update', $task), ['status' => TaskStatus::InProgress->value])
        ->assertRedirect(route('tasks.show', $task));
    $this->actingAs($employee)
        ->post(route('tasks.submissions.store', $task), ['notes' => 'Final resubmission with all requested corrections.'])
        ->assertRedirect(route('tasks.show', $task).'#review-timeline');
    $thirdSubmission = TaskSubmission::query()->whereNotIn('id', [$firstSubmission->getKey(), $secondSubmission->getKey()])->firstOrFail();

    $this->actingAs($manager)
        ->post(route('approvals.approve', $thirdSubmission), [
            'comment' => 'All requested corrections are complete. Approved.',
        ])
        ->assertRedirect(route('approvals.pending'));

    expect($task->fresh()->status)->toBe(TaskStatus::Completed)
        ->and($task->fresh()->completed_at)->not->toBeNull()
        ->and(TaskSubmission::query()->where('task_id', $task->getKey())->count())->toBe(3)
        ->and(Approval::query()->whereIn('task_submission_id', [$firstSubmission->id, $secondSubmission->id, $thirdSubmission->id])->count())->toBe(3)
        ->and(Approval::query()->where('decision', ApprovalDecision::ChangesRequested->value)->count())->toBe(2)
        ->and(Approval::query()->where('decision', ApprovalDecision::Approved->value)->count())->toBe(1);
});
