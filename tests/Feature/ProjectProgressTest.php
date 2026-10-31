<?php

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Services\ProjectProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('calculates progress using completed tasks only', function () {
    $project = Project::factory()->create();

    Task::factory()->count(2)->completed()->create(['project_id' => $project->id]);
    Task::factory()->count(2)->inProgress()->create(['project_id' => $project->id]);
    Task::factory()->create([
        'project_id' => $project->id,
        'status' => TaskStatus::Backlog,
    ]);

    expect(app(ProjectProgressService::class)->calculate($project))->toBe(40.0)
        ->and($project->progress_percentage)->toBe(40.0);
});

it('returns one hundred percent when every non-deleted task is completed', function () {
    $project = Project::factory()->create();

    Task::factory()->count(3)->completed()->create(['project_id' => $project->id]);

    expect(app(ProjectProgressService::class)->calculate($project))->toBe(100.0);
});

it('returns zero progress when a project has no tasks', function () {
    $project = Project::factory()->create();

    expect(app(ProjectProgressService::class)->calculate($project))->toBe(0.0)
        ->and($project->progress_percentage)->toBe(0.0);
});

it('excludes soft-deleted tasks from project progress', function () {
    $project = Project::factory()->create();

    Task::factory()->completed()->create(['project_id' => $project->id]);
    Task::factory()->inProgress()->create(['project_id' => $project->id]);
    $deletedTask = Task::factory()->completed()->create(['project_id' => $project->id]);
    $deletedTask->delete();

    expect(app(ProjectProgressService::class)->calculate($project))->toBe(50.0);
});

it('uses preloaded task aggregates without issuing relationship counts', function () {
    $project = Project::factory()->create();
    $project->setAttribute('tasks_count', 8);
    $project->setAttribute('completed_tasks_count', 3);

    expect(app(ProjectProgressService::class)->calculate($project))->toBe(37.5);
});
