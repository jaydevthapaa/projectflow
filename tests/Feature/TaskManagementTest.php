<?php

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskStatusHistory;
use App\Models\TimeEntry;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(RolePermissionSeeder::class)->run();
});

it('creates a task in backlog and automatically assigns it when an employee is selected', function () {
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('Manager');
    $employee = User::factory()->create(['is_active' => true]);
    $employee->assignRole('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);

    $response = $this->actingAs($manager)->post(route('tasks.store'), [
        'project_id' => $project->id,
        'title' => 'Prepare release notes',
        'description' => 'Document the release.',
        'assigned_employee_id' => $employee->id,
        'priority' => 'high',
        'deadline' => '2026-11-15',
        'estimated_hours' => 4.5,
    ]);

    $task = Task::query()->where('title', 'Prepare release notes')->firstOrFail();

    $response->assertRedirect(route('tasks.show', $task));
    expect($task->status)->toBe(TaskStatus::Assigned)
        ->and($task->assignees()->whereKey($employee->id)->exists())->toBeTrue();

    $history = TaskStatusHistory::query()->where('task_id', $task->id)->orderBy('id')->get();
    expect($history)->toHaveCount(2)
        ->and($history[0]->from_status)->toBeNull()
        ->and($history[0]->to_status)->toBe(TaskStatus::Backlog->value)
        ->and($history[0]->changed_by)->toBe($manager->id)
        ->and($history[1]->from_status)->toBe(TaskStatus::Backlog->value)
        ->and($history[1]->to_status)->toBe(TaskStatus::Assigned->value)
        ->and($history[1]->changed_by)->toBe($manager->id);
});

it('creates an unassigned task in backlog and records its initial state', function () {
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);

    $this->actingAs($manager)->post(route('tasks.store'), [
        'project_id' => $project->id,
        'title' => 'Unassigned task',
        'priority' => 'medium',
        'deadline' => null,
        'estimated_hours' => null,
    ])->assertSessionHasNoErrors();

    $task = Task::query()->where('title', 'Unassigned task')->firstOrFail();
    expect($task->status)->toBe(TaskStatus::Backlog)
        ->and($task->statusHistory)->toHaveCount(1)
        ->and($task->statusHistory->first()->to_status)->toBe(TaskStatus::Backlog->value);
});

it('rejects assigning an employee who is not a member of the project', function () {
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('Manager');
    $employee = User::factory()->create(['is_active' => true]);
    $employee->assignRole('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);

    $this->actingAs($manager)->post(route('tasks.store'), [
        'project_id' => $project->id,
        'title' => 'Invalid assignment',
        'priority' => 'low',
        'assigned_employee_id' => $employee->id,
    ])->assertSessionHasErrors('assigned_employee_id');
});

it('updates task details and advances backlog to assigned when the first assignee is added', function () {
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('Manager');
    $employee = User::factory()->create(['is_active' => true]);
    $employee->assignRole('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);
    $task = Task::factory()->create([
        'project_id' => $project->id,
        'status' => TaskStatus::Backlog,
    ]);

    $this->actingAs($manager)->put(route('tasks.update', $task), [
        'title' => 'Updated task title',
        'description' => 'Updated description.',
        'priority' => 'urgent',
        'deadline' => '2026-11-20',
        'estimated_hours' => 8,
        'assigned_employee_id' => $employee->id,
    ])->assertRedirect(route('tasks.show', $task));

    expect($task->fresh()->title)->toBe('Updated task title')
        ->and($task->fresh()->status)->toBe(TaskStatus::Assigned)
        ->and($task->assignees()->whereKey($employee->id)->exists())->toBeTrue();
});

it('renders task details including dates, actual hours, comments and status history', function () {
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $task = Task::factory()->create([
        'project_id' => $project->id,
        'title' => 'Show task details',
    ]);

    $this->actingAs($manager)
        ->get(route('tasks.show', $task))
        ->assertOk()
        ->assertSee('Show task details')
        ->assertSee('Created date')
        ->assertSee('Actual hours')
        ->assertSee('Completion date')
        ->assertSee('Status history')
        ->assertSee('Comments');
});


it('calculates actual hours from finalized time entries instead of storing a duplicate task value', function () {
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $task = Task::factory()->create(['project_id' => $project->id]);
    $entry = TimeEntry::factory()->create([
        'task_id' => $task->id,
        'started_at' => now()->subHours(2),
        'break_minutes' => 15,
    ]);
    $entry->finalize(now());

    expect($task->fresh()->actual_hours)->toBe(1.75);

    $this->actingAs($manager)
        ->get(route('tasks.show', $task))
        ->assertOk()
        ->assertSee('1.75');
});
