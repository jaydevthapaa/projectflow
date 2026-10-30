
<?php

use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskStatusHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('calculates project progress using all tasks', function () {
    $project = Project::factory()->create();

    Task::factory()->for($project)->create([
        'status' => TaskStatus::Completed,
    ]);

    Task::factory()->for($project)->create([
        'status' => TaskStatus::Backlog,
    ]);

    expect($project->progress_percentage)->toBe(50.0);
});

it('returns zero progress when no project tasks are completed', function () {
    $project = Project::factory()->create();

    Task::factory()->for($project)->create([
        'status' => TaskStatus::Assigned,
    ]);

    expect($project->progress_percentage)->toBe(0.0);
});

it('returns zero progress when a project has no tasks', function () {
    $project = Project::factory()->create();

    expect($project->progress_percentage)->toBe(0.0);
});

it('prevents updating task status history', function () {
    $history = TaskStatusHistory::factory()->create();

    expect(fn() => $history->update([
        'to_status' => TaskStatus::Completed->value,
    ]))->toThrow(LogicException::class);
});

it('prevents deleting task status history', function () {
    $history = TaskStatusHistory::factory()->create();

    expect(fn() => $history->delete())
        ->toThrow(LogicException::class);
});

it('prevents updating activity logs', function () {
    $activity = ActivityLog::factory()->create();

    expect(fn() => $activity->update([
        'action' => 'task.deleted',
    ]))->toThrow(LogicException::class);
});

it('prevents deleting activity logs', function () {
    $activity = ActivityLog::factory()->create();

    expect(fn() => $activity->delete())
        ->toThrow(LogicException::class);
});
