<?php

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskStatusHistory;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Services\TaskStatusService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

function phase5SubmissionScenario(): array
{
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('Manager');

    $employee = User::factory()->create(['is_active' => true]);
    $employee->assignRole('Employee');

    $otherEmployee = User::factory()->create(['is_active' => true]);
    $otherEmployee->assignRole('Employee');

    $project = Project::factory()->create(['manager_id' => $manager->getKey()]);
    $project->members()->attach([$employee->getKey(), $otherEmployee->getKey()]);

    $task = Task::factory()->inProgress()->create([
        'project_id' => $project->getKey(),
        'created_by' => $manager->getKey(),
    ]);
    $task->assignees()->attach($employee->getKey(), [
        'assigned_by' => $manager->getKey(),
    ]);

    return compact('manager', 'employee', 'otherEmployee', 'project', 'task');
}

it('allows an assigned employee to submit an in-progress task for review', function () {
    ['manager' => $manager, 'employee' => $employee, 'task' => $task] = phase5SubmissionScenario();

    $this->actingAs($employee)
        ->post(route('tasks.submissions.store', $task), [
            'notes' => 'Implemented the requested changes and completed the checks.',
        ])
        ->assertRedirect(route('tasks.show', $task).'#review-timeline')
        ->assertSessionHasNoErrors();

    $submission = TaskSubmission::query()->firstOrFail();

    expect($submission->task_id)->toBe($task->getKey())
        ->and($submission->submitted_by)->toBe($employee->getKey())
        ->and($submission->submitted_at)->not->toBeNull()
        ->and($task->fresh()->status)->toBe(TaskStatus::UnderReview);

    $history = TaskStatusHistory::query()
        ->where('task_id', $task->getKey())
        ->latest('id')
        ->firstOrFail();

    expect($history->from_status)->toBe(TaskStatus::InProgress->value)
        ->and($history->to_status)->toBe(TaskStatus::UnderReview->value)
        ->and($history->changed_by)->toBe($employee->getKey())
        ->and($history->created_at)->not->toBeNull();
});

it('prevents employees from submitting tasks assigned to someone else', function () {
    ['otherEmployee' => $otherEmployee, 'task' => $task] = phase5SubmissionScenario();

    $this->actingAs($otherEmployee)
        ->post(route('tasks.submissions.store', $task), [
            'notes' => 'I am attempting to submit another employee task.',
        ])
        ->assertForbidden();

    expect(TaskSubmission::query()->count())->toBe(0)
        ->and($task->fresh()->status)->toBe(TaskStatus::InProgress);
});

it('requires an in-progress task and meaningful submission notes', function () {
    ['employee' => $employee, 'task' => $task] = phase5SubmissionScenario();

    $task->update(['status' => TaskStatus::Assigned]);

    $this->actingAs($employee)
        ->post(route('tasks.submissions.store', $task), [
            'notes' => 'This should not be accepted yet.',
        ])
        ->assertForbidden();

    $task->update(['status' => TaskStatus::InProgress]);

    $this->actingAs($employee)
        ->post(route('tasks.submissions.store', $task), ['notes' => ''])
        ->assertSessionHasErrors('notes');

    expect(TaskSubmission::query()->count())->toBe(0);
});

it('prevents direct status updates into under review so submissions cannot be bypassed', function () {
    ['manager' => $manager, 'employee' => $employee, 'task' => $task] = phase5SubmissionScenario();

    $this->actingAs($employee)
        ->put(route('tasks.status.update', $task), [
            'status' => TaskStatus::UnderReview->value,
        ])
        ->assertForbidden();

    $this->actingAs($manager)
        ->put(route('tasks.status.update', $task), [
            'status' => TaskStatus::UnderReview->value,
        ])
        ->assertForbidden();

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('Super Admin');

    $this->actingAs($admin)
        ->put(route('tasks.status.update', $task), [
            'status' => TaskStatus::UnderReview->value,
        ])
        ->assertForbidden();

    expect($task->fresh()->status)->toBe(TaskStatus::InProgress)
        ->and(TaskSubmission::query()->count())->toBe(0);
});

it('allows an employee to return a changes-required task to in progress before resubmitting', function () {
    ['employee' => $employee, 'task' => $task] = phase5SubmissionScenario();
    $task->update(['status' => TaskStatus::ChangesRequired]);

    $this->actingAs($employee)
        ->put(route('tasks.status.update', $task), [
            'status' => TaskStatus::InProgress->value,
        ])
        ->assertRedirect(route('tasks.show', $task));

    expect($task->fresh()->status)->toBe(TaskStatus::InProgress);
});
