
<?php

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('calculates project progress from completed tasks', function () {
    $project = Project::create([
        'name' => 'Progress Test Project',
        'status' => ProjectStatus::Planning,
    ]);

    foreach (
        [
            TaskStatus::Completed,
            TaskStatus::Completed,
            TaskStatus::InProgress,
        ] as $index => $status
    ) {
        Task::create([
            'project_id' => $project->id,
            'title' => 'Task ' . ($index + 1),
            'status' => $status,
        ]);
    }

    expect($project->progress_percentage)->toBe(66.67);
});

it('returns zero progress when a project has no tasks', function () {
    $project = Project::create([
        'name' => 'Empty Project',
        'status' => ProjectStatus::Planning,
    ]);

    expect($project->progress_percentage)->toBe(0.0);
});

it('filters active overdue and project-specific tasks', function () {
    $firstProject = Project::create(['name' => 'Project A']);
    $secondProject = Project::create(['name' => 'Project B']);

    Task::create([
        'project_id' => $firstProject->id,
        'title' => 'Overdue task',
        'status' => TaskStatus::Backlog,
        'deadline' => today()->subDay(),
    ]);

    Task::create([
        'project_id' => $firstProject->id,
        'title' => 'Completed task',
        'status' => TaskStatus::Completed,
        'deadline' => today()->subDay(),
    ]);

    Task::create([
        'project_id' => $secondProject->id,
        'title' => 'Future task',
        'status' => TaskStatus::InProgress,
        'deadline' => today()->addDay(),
    ]);

    expect(Task::overdue()->count())->toBe(1)
        ->and(Task::active()->count())->toBe(2)
        ->and(Task::forProject($firstProject)->count())->toBe(2);
});


it('calculates actual hours from finalized time entries only', function () {
    $project = Project::create([
        'name' => 'Time Tracking Project',
    ]);

    $task = Task::create([
        'project_id' => $project->id,
        'title' => 'Tracked task',
        'status' => TaskStatus::InProgress,
        'priority' => TaskPriority::Medium,
    ]);

    // First finalized entry: 90 minutes.
    $firstStart = now()->subHours(2);

    $firstEntry = TimeEntry::create([
        'task_id' => $task->id,
        'started_at' => $firstStart,
        'break_minutes' => 0,
    ]);

    $firstEntry->finalize(
        $firstStart->copy()->addMinutes(90)
    );

    // Second finalized entry: 30 minutes.
    $secondStart = now()->subMinutes(30);

    $secondEntry = TimeEntry::create([
        'task_id' => $task->id,
        'started_at' => $secondStart,
        'break_minutes' => 0,
    ]);

    $secondEntry->finalize(
        $secondStart->copy()->addMinutes(30)
    );

    // Unfinished entry must not contribute to actual hours.
    $unfinishedEntry = TimeEntry::create([
        'task_id' => $task->id,
        'started_at' => now(),
        'break_minutes' => 0,
    ]);

    // Simulate inconsistent data to verify the accessor
    // still excludes entries without ended_at.
    $unfinishedEntry->forceFill([
        'total_minutes' => 500,
    ])->save();

    expect($task->actual_hours)->toBe(2.0);
});


it('calculates fractional actual hours correctly', function () {
    $project = Project::factory()->create();

    $task = Task::factory()
        ->for($project)
        ->create();

    $entry = TimeEntry::factory()->create([
        'task_id' => $task->id,
        'ended_at' => now(),
    ]);

    $entry->forceFill([
        'total_minutes' => 75,
    ])->save();

    expect($task->actual_hours)->toBe(1.25);
});
