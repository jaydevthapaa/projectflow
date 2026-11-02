<?php

use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Services\TimeEntryService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
    Carbon::setTestNow(Carbon::parse('2026-11-02 12:00:00'));
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function phase7User(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

/** @return array{Project, Task} */
function phase7AssignedTask(User $manager, User $employee, array $taskAttributes = []): array
{
    $project = Project::factory()->create(['manager_id' => $manager->getKey()]);
    $project->members()->attach($employee->getKey());
    $task = Task::factory()->inProgress()->create([
        'project_id' => $project->getKey(),
        'estimated_hours' => 8,
        ...$taskAttributes,
    ]);
    $task->assignees()->attach($employee->getKey(), [
        'assigned_by' => $manager->getKey(),
    ]);

    return [$project, $task];
}

it('starts and stops an employee timer and updates task actual hours', function (): void {
    $manager = phase7User('Manager');
    $employee = phase7User('Employee');
    [$project, $task] = phase7AssignedTask($manager, $employee);

    Carbon::setTestNow(Carbon::parse('2026-11-02 09:00:00'));

    actingAs($employee)
        ->post(route('tasks.time-entries.start', $task), ['notes' => 'Implementing the report'])
        ->assertRedirect(route('tasks.show', $task));

    $entry = TimeEntry::query()->where('user_id', $employee->id)->firstOrFail();
    expect($entry->ended_at)->toBeNull()
        ->and($entry->notes)->toBe('Implementing the report');

    Carbon::setTestNow(Carbon::parse('2026-11-02 11:00:00'));

    actingAs($employee)
        ->post(route('time-entries.stop', $entry), [
            'break_minutes' => 15,
            'notes' => 'Report implementation completed for today',
        ])
        ->assertRedirect();

    $entry->refresh();
    expect($entry->total_minutes)->toBe(105)
        ->and($entry->break_minutes)->toBe(15)
        ->and($task->fresh()->actual_hours)->toBe(1.75)
        ->and(ActivityLog::query()->whereIn('action', ['time_entry.started', 'time_entry.stopped'])->count())->toBe(2);
});

it('prevents a user from running two timers at once', function (): void {
    $manager = phase7User('Manager');
    $employee = phase7User('Employee');
    [$project, $firstTask] = phase7AssignedTask($manager, $employee);
    $secondTask = Task::factory()->inProgress()->create(['project_id' => $project->id]);
    $secondTask->assignees()->attach($employee->id, ['assigned_by' => $manager->id]);

    actingAs($employee)->post(route('tasks.time-entries.start', $firstTask))->assertRedirect();
    actingAs($employee)
        ->post(route('tasks.time-entries.start', $secondTask))
        ->assertSessionHasErrors('started_at');

    expect(TimeEntry::query()->where('user_id', $employee->id)->whereNull('ended_at')->count())->toBe(1);
});

it('blocks manual entries that overlap an existing entry across different tasks', function (): void {
    $manager = phase7User('Manager');
    $employee = phase7User('Employee');
    [$project, $firstTask] = phase7AssignedTask($manager, $employee);
    $secondTask = Task::factory()->inProgress()->create(['project_id' => $project->id]);
    $secondTask->assignees()->attach($employee->id, ['assigned_by' => $manager->id]);

    app(TimeEntryService::class)->createManualEntry($employee, $firstTask, [
        'started_at' => '2026-11-02 09:00:00',
        'ended_at' => '2026-11-02 11:00:00',
        'break_minutes' => 0,
        'notes' => 'First task',
    ]);

    expect(fn() => app(TimeEntryService::class)->createManualEntry($employee, $secondTask, [
        'started_at' => '2026-11-02 10:00:00',
        'ended_at' => '2026-11-02 12:00:00',
        'break_minutes' => 0,
        'notes' => 'Overlapping task',
    ]))->toThrow(ValidationException::class);
});

it('allows time entries whose boundaries touch but do not overlap', function (): void {
    $manager = phase7User('Manager');
    $employee = phase7User('Employee');
    [$project, $task] = phase7AssignedTask($manager, $employee);

    $service = app(TimeEntryService::class);
    $first = $service->createManualEntry($employee, $task, [
        'started_at' => '2026-11-02 08:00:00',
        'ended_at' => '2026-11-02 10:00:00',
        'break_minutes' => 0,
    ]);
    $second = $service->createManualEntry($employee, $task, [
        'started_at' => '2026-11-02 10:00:00',
        'ended_at' => '2026-11-02 12:00:00',
        'break_minutes' => 0,
    ]);

    expect($first->total_minutes)->toBe(120)
        ->and($second->total_minutes)->toBe(120);
});

it('blocks a manual entry that overlaps an already running timer', function (): void {
    $manager = phase7User('Manager');
    $employee = phase7User('Employee');
    [$project, $task] = phase7AssignedTask($manager, $employee);
    $service = app(TimeEntryService::class);

    Carbon::setTestNow(Carbon::parse('2026-11-02 09:00:00'));
    $service->startTimer($employee, $task);
    Carbon::setTestNow(Carbon::parse('2026-11-02 12:00:00'));

    expect(fn() => $service->createManualEntry($employee, $task, [
        'started_at' => '2026-11-02 10:00:00',
        'ended_at' => '2026-11-02 11:00:00',
        'break_minutes' => 0,
    ]))->toThrow(ValidationException::class);
});

it('rejects future manual time entries', function (): void {
    $manager = phase7User('Manager');
    $employee = phase7User('Employee');
    [$project, $task] = phase7AssignedTask($manager, $employee);

    actingAs($employee)
        ->post(route('time-entries.manual.store'), [
            'task_id' => $task->id,
            'started_at' => '2026-11-02T13:00',
            'ended_at' => '2026-11-02T14:00',
            'break_minutes' => 0,
            'notes' => 'Future work',
        ])
        ->assertSessionHasErrors(['started_at', 'ended_at']);
});

it('rejects a break longer than the elapsed time', function (): void {
    $manager = phase7User('Manager');
    $employee = phase7User('Employee');
    [$project, $task] = phase7AssignedTask($manager, $employee);

    actingAs($employee)
        ->post(route('time-entries.manual.store'), [
            'task_id' => $task->id,
            'started_at' => '2026-11-02T09:00',
            'ended_at' => '2026-11-02T09:30',
            'break_minutes' => 40,
        ])
        ->assertSessionHasErrors('break_minutes');
});

it('allows an employee to add edit and delete only their own manual entries', function (): void {
    $manager = phase7User('Manager');
    $employee = phase7User('Employee');
    $otherEmployee = phase7User('Employee');
    [$project, $task] = phase7AssignedTask($manager, $employee);
    $project->members()->attach($otherEmployee->id);
    $task->assignees()->attach($otherEmployee->id, ['assigned_by' => $manager->id]);

    $entry = app(TimeEntryService::class)->createManualEntry($employee, $task, [
        'started_at' => '2026-11-02 08:00:00',
        'ended_at' => '2026-11-02 09:00:00',
        'break_minutes' => 0,
    ]);

    actingAs($otherEmployee)
        ->put(route('time-entries.update', $entry), [
            'started_at' => '2026-11-02T08:00',
            'ended_at' => '2026-11-02T09:30',
            'break_minutes' => 0,
        ])
        ->assertForbidden();

    actingAs($employee)
        ->put(route('time-entries.update', $entry), [
            'started_at' => '2026-11-02T08:00',
            'ended_at' => '2026-11-02T09:30',
            'break_minutes' => 0,
            'notes' => 'Corrected duration',
        ])
        ->assertRedirect();

    expect($entry->fresh()->total_minutes)->toBe(90);

    actingAs($employee)->delete(route('time-entries.destroy', $entry))->assertRedirect();
    expect(TimeEntry::query()->whereKey($entry->id)->exists())->toBeFalse();
});

it('allows managers to view time entries only for projects they manage', function (): void {
    $manager = phase7User('Manager');
    $otherManager = phase7User('Manager');
    $employee = phase7User('Employee');
    [$project, $task] = phase7AssignedTask($manager, $employee);
    [$otherProject, $otherTask] = phase7AssignedTask($otherManager, $employee);
    $entry = app(TimeEntryService::class)->createManualEntry($employee, $task, [
        'started_at' => '2026-11-02 08:00:00',
        'ended_at' => '2026-11-02 09:00:00',
        'break_minutes' => 0,
    ]);

    actingAs($manager)
        ->get(route('projects.time-entries.index', $project))
        ->assertOk()
        ->assertSee($entry->user->name);

    actingAs($manager)
        ->get(route('projects.time-entries.index', $otherProject))
        ->assertForbidden();
});

it('does not allow a manager to edit or delete employee time entries', function (): void {
    $manager = phase7User('Manager');
    $employee = phase7User('Employee');
    [$project, $task] = phase7AssignedTask($manager, $employee);
    $entry = app(TimeEntryService::class)->createManualEntry($employee, $task, [
        'started_at' => '2026-11-02 08:00:00',
        'ended_at' => '2026-11-02 09:00:00',
        'break_minutes' => 0,
    ]);

    actingAs($manager)
        ->put(route('time-entries.update', $entry), [
            'started_at' => '2026-11-02T08:00',
            'ended_at' => '2026-11-02T09:30',
            'break_minutes' => 0,
        ])
        ->assertForbidden();

    actingAs($manager)->delete(route('time-entries.destroy', $entry))->assertForbidden();
});

it('shows each employee only their own entries on the weekly My Time page', function (): void {
    $manager = phase7User('Manager');
    $employee = phase7User('Employee');
    $otherEmployee = phase7User('Employee');
    [$project, $task] = phase7AssignedTask($manager, $employee);
    $otherTask = Task::factory()->inProgress()->create(['project_id' => $project->id]);
    $otherTask->assignees()->attach($otherEmployee->id, ['assigned_by' => $manager->id]);

    $own = app(TimeEntryService::class)->createManualEntry($employee, $task, [
        'started_at' => '2026-11-02 08:00:00',
        'ended_at' => '2026-11-02 10:00:00',
        'break_minutes' => 15,
    ]);
    app(TimeEntryService::class)->createManualEntry($otherEmployee, $otherTask, [
        'started_at' => '2026-11-02 08:00:00',
        'ended_at' => '2026-11-02 11:00:00',
        'break_minutes' => 0,
    ]);

    actingAs($employee)
        ->get(route('my-time'))
        ->assertOk()
        ->assertSee('My Time')
        ->assertSee($own->task->title)
        ->assertDontSee($otherTask->title)
        ->assertSee('1h 45m');
});

it('calculates estimate variance and identifies overruns', function (): void {
    $manager = phase7User('Manager');
    $employee = phase7User('Employee');
    [$project, $task] = phase7AssignedTask($manager, $employee, ['estimated_hours' => 8]);

    app(TimeEntryService::class)->createManualEntry($employee, $task, [
        'started_at' => '2026-11-02 00:00:00',
        'ended_at' => '2026-11-02 11:00:00',
        'break_minutes' => 0,
    ]);

    $summary = app(TimeEntryService::class)->varianceForTask($task->fresh());

    expect($summary['estimated_hours'])->toBe(8.0)
        ->and($summary['actual_hours'])->toBe(11.0)
        ->and($summary['variance_hours'])->toBe(3.0)
        ->and($summary['is_overrun'])->toBeTrue();

    actingAs($manager)
        ->get(route('tasks.show', $task))
        ->assertOk()
        ->assertSee('Variance')
        ->assertSee('+3.00 h')
        ->assertSee('Over estimate');
});

it('records a manual entry and uses finalized minutes in task actual hours', function (): void {
    $manager = phase7User('Manager');
    $employee = phase7User('Employee');
    [$project, $task] = phase7AssignedTask($manager, $employee);

    actingAs($employee)
        ->post(route('time-entries.manual.store'), [
            'task_id' => $task->id,
            'started_at' => '2026-11-02T09:00',
            'ended_at' => '2026-11-02T11:30',
            'break_minutes' => 30,
            'notes' => 'Manual entry',
        ])
        ->assertRedirect();

    expect(TimeEntry::query()->where('task_id', $task->id)->firstOrFail()->total_minutes)->toBe(120)
        ->and($task->fresh()->actual_hours)->toBe(2.0);
});

it('does not allow employees to track a task they are not assigned to', function (): void {
    $manager = phase7User('Manager');
    $employee = phase7User('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee->id);
    $task = Task::factory()->inProgress()->create(['project_id' => $project->id]);

    actingAs($employee)
        ->post(route('tasks.time-entries.start', $task))
        ->assertForbidden();

    expect(TimeEntry::query()->count())->toBe(0);
});

it('calculates a negative variance without flagging an overrun', function (): void {
    $manager = phase7User('Manager');
    $employee = phase7User('Employee');
    [$project, $task] = phase7AssignedTask($manager, $employee, ['estimated_hours' => 8]);

    app(TimeEntryService::class)->createManualEntry($employee, $task, [
        'started_at' => '2026-11-02 08:00:00',
        'ended_at' => '2026-11-02 10:00:00',
        'break_minutes' => 0,
    ]);

    $summary = app(TimeEntryService::class)->varianceForTask($task->fresh());

    expect($summary['actual_hours'])->toBe(2.0)
        ->and($summary['variance_hours'])->toBe(-6.0)
        ->and($summary['is_overrun'])->toBeFalse();
});

it('does not expose My Time to viewers', function (): void {
    $viewer = phase7User('Viewer');

    actingAs($viewer)->get(route('my-time'))->assertForbidden();
});
