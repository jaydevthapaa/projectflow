<?php

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(RolePermissionSeeder::class)->run();
});

function phase4UserWithRole(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

it('allows super admins to manage tasks in any project', function () {
    $admin = phase4UserWithRole('Super Admin');
    $manager = phase4UserWithRole('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $task = Task::factory()->create(['project_id' => $project->id]);

    $this->actingAs($admin)->get(route('tasks.show', $task))->assertOk();
    $this->actingAs($admin)->get(route('tasks.edit', $task))->assertOk();
    $this->actingAs($admin)->put(route('tasks.update', $task), [
        'title' => 'Admin task update',
        'description' => 'Updated by an administrator.',
        'priority' => 'high',
        'deadline' => null,
        'estimated_hours' => 3,
        'assigned_employee_id' => null,
    ])->assertRedirect(route('tasks.show', $task));

    expect($task->fresh()->title)->toBe('Admin task update');
});

it('allows managers to create and edit tasks only in projects they manage', function () {
    $manager = phase4UserWithRole('Manager');
    $otherManager = phase4UserWithRole('Manager');
    $ownedProject = Project::factory()->create(['manager_id' => $manager->id]);
    $otherProject = Project::factory()->create(['manager_id' => $otherManager->id]);
    $ownedTask = Task::factory()->create(['project_id' => $ownedProject->id]);
    $otherTask = Task::factory()->create(['project_id' => $otherProject->id]);

    $this->actingAs($manager)->get(route('tasks.edit', $ownedTask))->assertOk();
    $this->actingAs($manager)->get(route('tasks.edit', $otherTask))->assertForbidden();

    $this->actingAs($manager)->post(route('tasks.store'), [
        'project_id' => $otherProject->id,
        'title' => 'Unauthorized task',
        'priority' => 'medium',
    ])->assertForbidden();
});

it('allows employees to advance only tasks assigned to them', function () {
    $manager = phase4UserWithRole('Manager');
    $employee = phase4UserWithRole('Employee');
    $otherEmployee = phase4UserWithRole('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach([$employee->id, $otherEmployee->id]);

    $task = Task::factory()->assigned()->create(['project_id' => $project->id]);
    $task->assignees()->attach($employee->id, ['assigned_by' => $manager->id]);
    $unassignedTask = Task::factory()->assigned()->create(['project_id' => $project->id]);

    $this->actingAs($employee)->put(route('tasks.status.update', $task), [
        'status' => TaskStatus::InProgress->value,
    ])->assertRedirect(route('tasks.show', $task));

    $this->actingAs($otherEmployee)->put(route('tasks.status.update', $unassignedTask), [
        'status' => TaskStatus::InProgress->value,
    ])->assertForbidden();

    expect($task->fresh()->status)->toBe(TaskStatus::InProgress)
        ->and($unassignedTask->fresh()->status)->toBe(TaskStatus::Assigned);
});

it('prevents employees from changing task details even when assigned', function () {
    $manager = phase4UserWithRole('Manager');
    $employee = phase4UserWithRole('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);
    $task = Task::factory()->assigned()->create(['project_id' => $project->id]);
    $task->assignees()->attach($employee->id, ['assigned_by' => $manager->id]);

    $this->actingAs($employee)
        ->put(route('tasks.update', $task), [
            'title' => 'Employee altered title',
            'priority' => 'high',
        ])
        ->assertForbidden();

    expect($task->fresh()->title)->not->toBe('Employee altered title');
});

it('allows viewers to read tasks but not edit, comment or change status', function () {
    $viewer = phase4UserWithRole('Viewer');
    $manager = phase4UserWithRole('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $task = Task::factory()->create(['project_id' => $project->id]);

    $this->actingAs($viewer)->get(route('tasks.index'))->assertOk()->assertSee($task->title);
    $this->actingAs($viewer)->get(route('tasks.show', $task))->assertOk();
    $this->actingAs($viewer)->get(route('tasks.edit', $task))->assertForbidden();
    $this->actingAs($viewer)->post(route('tasks.comments.store', $task), [
        'body' => 'Read-only viewer comment',
    ])->assertForbidden();
});

it('allows employees to view only tasks in projects where they are members', function () {
    $manager = phase4UserWithRole('Manager');
    $employee = phase4UserWithRole('Employee');
    $memberProject = Project::factory()->create(['manager_id' => $manager->id]);
    $otherProject = Project::factory()->create(['manager_id' => $manager->id]);
    $memberProject->members()->attach($employee);
    $memberTask = Task::factory()->create(['project_id' => $memberProject->id]);
    $otherTask = Task::factory()->create(['project_id' => $otherProject->id]);

    $this->actingAs($employee)
        ->get(route('tasks.index'))
        ->assertOk()
        ->assertSee($memberTask->title)
        ->assertDontSee($otherTask->title);

    $this->actingAs($employee)->get(route('tasks.show', $otherTask))->assertForbidden();
});

it('allows managers to approve or request changes only in their own projects', function () {
    $manager = phase4UserWithRole('Manager');
    $otherManager = phase4UserWithRole('Manager');
    $ownedProject = Project::factory()->create(['manager_id' => $manager->id]);
    $otherProject = Project::factory()->create(['manager_id' => $otherManager->id]);
    $ownedTask = Task::factory()->underReview()->create(['project_id' => $ownedProject->id]);
    $otherTask = Task::factory()->underReview()->create(['project_id' => $otherProject->id]);

    $this->actingAs($manager)->put(route('tasks.status.update', $ownedTask), [
        'status' => TaskStatus::Completed->value,
    ])->assertRedirect(route('tasks.show', $ownedTask));

    $this->actingAs($manager)->put(route('tasks.status.update', $otherTask), [
        'status' => TaskStatus::Completed->value,
    ])->assertForbidden();
});


it('lets employees progress their assigned task through submission and requested changes only', function () {
    $manager = phase4UserWithRole('Manager');
    $employee = phase4UserWithRole('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);
    $task = Task::factory()->assigned()->create(['project_id' => $project->id]);
    $task->assignees()->attach($employee->id, ['assigned_by' => $manager->id]);

    $this->actingAs($employee)->put(route('tasks.status.update', $task), [
        'status' => TaskStatus::InProgress->value,
    ])->assertRedirect(route('tasks.show', $task));

    $this->actingAs($employee)->put(route('tasks.status.update', $task), [
        'status' => TaskStatus::UnderReview->value,
    ])->assertRedirect(route('tasks.show', $task));

    $this->actingAs($manager)->put(route('tasks.status.update', $task), [
        'status' => TaskStatus::ChangesRequired->value,
    ])->assertRedirect(route('tasks.show', $task));

    $this->actingAs($employee)->put(route('tasks.status.update', $task), [
        'status' => TaskStatus::InProgress->value,
    ])->assertRedirect(route('tasks.show', $task));

    expect($task->fresh()->status)->toBe(TaskStatus::InProgress);
});

it('does not allow employees to complete tasks or change progress on another employees task', function () {
    $manager = phase4UserWithRole('Manager');
    $employee = phase4UserWithRole('Employee');
    $otherEmployee = phase4UserWithRole('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach([$employee->id, $otherEmployee->id]);
    $task = Task::factory()->underReview()->create(['project_id' => $project->id]);
    $task->assignees()->attach($employee->id, ['assigned_by' => $manager->id]);

    $this->actingAs($employee)->put(route('tasks.status.update', $task), [
        'status' => TaskStatus::Completed->value,
    ])->assertForbidden();

    $this->actingAs($otherEmployee)->put(route('tasks.status.update', $task), [
        'status' => TaskStatus::ChangesRequired->value,
    ])->assertForbidden();
});
