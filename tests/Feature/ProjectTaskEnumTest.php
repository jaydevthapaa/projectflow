<?php

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('casts project status to ProjectStatus enum', function () {
    $project = Project::create([
        'name' => 'Enum Test Project',
        'status' => ProjectStatus::Active,
    ]);

    expect($project->fresh()->status)
        ->toBe(ProjectStatus::Active);
});

it('casts task status and priority to their enums', function () {
    $project = Project::create([
        'name' => 'Task Enum Project',
        'status' => ProjectStatus::Planning,
    ]);

    $task = Task::create([
        'project_id' => $project->id,
        'title' => 'Test task',
        'status' => TaskStatus::InProgress,
        'priority' => TaskPriority::High,
    ]);

    $task = $task->fresh();

    expect($task->status)->toBe(TaskStatus::InProgress)
        ->and($task->priority)->toBe(TaskPriority::High);
});

it('uses valid enum values for database defaults', function () {
    $project = Project::create([
        'name' => 'Default Status Project',
    ]);

    $task = Task::create([
        'project_id' => $project->id,
        'title' => 'Default Status Task',
    ]);

    $project = $project->fresh();
    $task = $task->fresh();

    expect($project->status)->toBe(ProjectStatus::Planning)
        ->and($task->status)->toBe(TaskStatus::Backlog)
        ->and($task->priority)->toBe(TaskPriority::Medium);
});
