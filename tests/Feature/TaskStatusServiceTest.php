
<?php

use App\Enums\TaskStatus;
use App\Exceptions\InvalidTaskStatusTransition;
use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\TaskStatusHistory;
use App\Models\User;
use App\Services\TaskStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('updates task status and records history and activity', function () {
    $task = Task::factory()->create([
        'status' => TaskStatus::Assigned,
    ]);

    $manager = User::factory()->create();

    $updatedTask = app(TaskStatusService::class)->changeStatus(
        $task,
        TaskStatus::InProgress,
        $manager
    );

    expect($updatedTask->status)
        ->toBe(TaskStatus::InProgress);

    $history = TaskStatusHistory::firstOrFail();

    expect($history->from_status)->toBe('assigned')
        ->and($history->to_status)->toBe('in_progress')
        ->and($history->changed_by)->toBe($manager->id);

    $activity = ActivityLog::firstOrFail();

    expect($activity->action)->toBe('task.status_changed')
        ->and($activity->user_id)->toBe($manager->id)
        ->and($activity->properties['from_status'])->toBe('assigned')
        ->and($activity->properties['to_status'])->toBe('in_progress');
});

it('does not create duplicate history when status remains unchanged', function () {
    $task = Task::factory()->create([
        'status' => TaskStatus::Backlog,
    ]);

    app(TaskStatusService::class)->changeStatus(
        $task,
        TaskStatus::Backlog
    );

    expect(TaskStatusHistory::count())->toBe(0)
        ->and(ActivityLog::count())->toBe(0);
});

it('sets completed_at when a task is completed after review', function () {
    $task = Task::factory()->create([
        'status' => TaskStatus::UnderReview,
        'completed_at' => null,
    ]);

    $completedTask = app(TaskStatusService::class)->changeStatus(
        $task,
        TaskStatus::Completed
    );

    expect($completedTask->status)->toBe(TaskStatus::Completed)
        ->and($completedTask->completed_at)->not->toBeNull();
});

it('supports the changes requested workflow', function () {
    $task = Task::factory()->create([
        'status' => TaskStatus::UnderReview,
        'completed_at' => null,
    ]);

    $service = app(TaskStatusService::class);

    $task = $service->changeStatus(
        $task,
        TaskStatus::ChangesRequired
    );

    expect($task->status)->toBe(TaskStatus::ChangesRequired);

    $task = $service->changeStatus(
        $task,
        TaskStatus::InProgress
    );

    expect($task->status)->toBe(TaskStatus::InProgress)
        ->and($task->completed_at)->toBeNull()
        ->and(TaskStatusHistory::count())->toBe(2)
        ->and(ActivityLog::count())->toBe(2);
});

it('rejects invalid status transitions without changing records', function () {
    $task = Task::factory()->create([
        'status' => TaskStatus::Backlog,
    ]);

    expect(fn() => app(TaskStatusService::class)->changeStatus(
        $task,
        TaskStatus::Completed
    ))->toThrow(InvalidTaskStatusTransition::class);

    expect($task->fresh()->status)->toBe(TaskStatus::Backlog)
        ->and(TaskStatusHistory::count())->toBe(0)
        ->and(ActivityLog::count())->toBe(0);
});

it('does not allow completed tasks to be reopened', function () {
    $task = Task::factory()->completed()->create();

    expect(fn() => app(TaskStatusService::class)->changeStatus(
        $task,
        TaskStatus::InProgress
    ))->toThrow(InvalidTaskStatusTransition::class);

    expect($task->fresh()->status)->toBe(TaskStatus::Completed)
        ->and($task->fresh()->completed_at)->not->toBeNull()
        ->and(TaskStatusHistory::count())->toBe(0)
        ->and(ActivityLog::count())->toBe(0);
});
