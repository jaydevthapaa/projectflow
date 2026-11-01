<?php

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Services\SubmissionService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

it('shows managers only pending submissions from projects they manage', function () {
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('Manager');
    $otherManager = User::factory()->create(['is_active' => true]);
    $otherManager->assignRole('Manager');
    $employee = User::factory()->create(['is_active' => true]);
    $employee->assignRole('Employee');

    $ownedProject = Project::factory()->create(['manager_id' => $manager->getKey()]);
    $otherProject = Project::factory()->create(['manager_id' => $otherManager->getKey()]);
    $ownedProject->members()->attach($employee->getKey());
    $otherProject->members()->attach($employee->getKey());

    $ownedTask = Task::factory()->inProgress()->create(['project_id' => $ownedProject->getKey()]);
    $otherTask = Task::factory()->inProgress()->create(['project_id' => $otherProject->getKey()]);
    $ownedTask->assignees()->attach($employee->getKey(), ['assigned_by' => $manager->getKey()]);
    $otherTask->assignees()->attach($employee->getKey(), ['assigned_by' => $otherManager->getKey()]);

    $ownedSubmission = app(SubmissionService::class)->submit($ownedTask, $employee, 'Owned project submission.');
    $otherSubmission = app(SubmissionService::class)->submit($otherTask, $employee, 'Other manager submission.');

    $this->actingAs($manager)
        ->get(route('approvals.pending'))
        ->assertOk()
        ->assertSee($ownedSubmission->notes)
        ->assertDontSee($otherSubmission->notes);
});

it('allows super admins to see pending submissions across all projects', function () {
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('Manager');
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('Super Admin');
    $employee = User::factory()->create(['is_active' => true]);
    $employee->assignRole('Employee');

    $project = Project::factory()->create(['manager_id' => $manager->getKey()]);
    $project->members()->attach($employee->getKey());
    $task = Task::factory()->inProgress()->create(['project_id' => $project->getKey()]);
    $task->assignees()->attach($employee->getKey(), ['assigned_by' => $manager->getKey()]);
    $submission = app(SubmissionService::class)->submit($task, $employee, 'Admin-visible pending submission.');

    $this->actingAs($admin)
        ->get(route('approvals.pending'))
        ->assertOk()
        ->assertSee($submission->notes);
});

it('denies employees and viewers access to the pending approvals page', function () {
    $employee = User::factory()->create(['is_active' => true]);
    $employee->assignRole('Employee');
    $viewer = User::factory()->create(['is_active' => true]);
    $viewer->assignRole('Viewer');

    $this->actingAs($employee)->get(route('approvals.pending'))->assertForbidden();
    $this->actingAs($viewer)->get(route('approvals.pending'))->assertForbidden();
});

it('renders each submission and review decision in chronological task timeline', function () {
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('Manager');
    $employee = User::factory()->create(['is_active' => true]);
    $employee->assignRole('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->getKey()]);
    $project->members()->attach($employee->getKey());
    $task = Task::factory()->inProgress()->create([
        'project_id' => $project->getKey(),
        'title' => 'Timeline task',
    ]);
    $task->assignees()->attach($employee->getKey(), ['assigned_by' => $manager->getKey()]);

    $submission = app(SubmissionService::class)->submit($task, $employee, 'Timeline submission notes.');
    $this->actingAs($manager)->post(route('approvals.request-changes', $submission), [
        'comment' => 'Timeline reviewer feedback.',
    ])->assertRedirect(route('approvals.pending'));

    $this->actingAs($employee)->get(route('tasks.show', $task))
        ->assertOk()
        ->assertSee('Submission & review timeline', false)
        ->assertSee('Submitted')
        ->assertSee('Reviewed — Changes requested')
        ->assertSee('Timeline submission notes.')
        ->assertSee('Timeline reviewer feedback.');
});
