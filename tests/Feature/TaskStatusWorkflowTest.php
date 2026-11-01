<?php

use App\Enums\TaskStatus;
use App\Exceptions\InvalidTaskStatusTransition;
use App\Models\Task;
use App\Models\TaskStatusHistory;
use App\Models\User;
use App\Services\TaskStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('accepts every transition defined by the task workflow', function () {
    $validTransitions = [
        [TaskStatus::Backlog, TaskStatus::Assigned],
        [TaskStatus::Assigned, TaskStatus::InProgress],
        [TaskStatus::InProgress, TaskStatus::UnderReview],
        [TaskStatus::UnderReview, TaskStatus::Completed],
        [TaskStatus::UnderReview, TaskStatus::ChangesRequired],
        [TaskStatus::ChangesRequired, TaskStatus::InProgress],
    ];

    $actor = User::factory()->create();
    $service = app(TaskStatusService::class);

    foreach ($validTransitions as [$from, $to]) {
        $task = Task::factory()->create([
            'status' => $from,
            'completed_at' => null,
        ]);

        if ($to === TaskStatus::Assigned) {
            $assignee = User::factory()->create();
            $task->assignees()->attach($assignee->id, [
                'assigned_by' => $actor->id,
            ]);
        }

        $updated = $service->changeStatus($task, $to, $actor);

        expect($updated->status)->toBe($to);

        $history = TaskStatusHistory::query()
            ->where('task_id', $task->getKey())
            ->latest('id')
            ->firstOrFail();

        expect($history->from_status)->toBe($from->value)
            ->and($history->to_status)->toBe($to->value)
            ->and($history->changed_by)->toBe($actor->getKey())
            ->and($history->created_at)->not->toBeNull();

        if ($to === TaskStatus::Completed) {
            expect($updated->completed_at)->not->toBeNull();
        } else {
            expect($updated->completed_at)->toBeNull();
        }
    }
});

it('rejects every transition not present in the workflow matrix', function () {
    $service = app(TaskStatusService::class);

    foreach (TaskStatus::cases() as $from) {
        foreach (TaskStatus::cases() as $to) {
            if ($from === $to || in_array($to, $service->allowedTransitions($from), true)) {
                continue;
            }

            $task = Task::factory()->create([
                'status' => $from,
                'completed_at' => $from === TaskStatus::Completed ? now() : null,
            ]);

            expect(fn () => $service->changeStatus($task, $to))
                ->toThrow(InvalidTaskStatusTransition::class);

            expect($task->fresh()->status)->toBe($from)
                ->and(TaskStatusHistory::query()->where('task_id', $task->id)->count())->toBe(0);
        }
    }
});

it('records the initial backlog state with its actor and timestamp', function () {
    $actor = User::factory()->create();
    $task = Task::factory()->create(['status' => TaskStatus::Backlog]);

    $history = app(TaskStatusService::class)->recordInitialStatus($task, $actor);

    expect($history->from_status)->toBeNull()
        ->and($history->to_status)->toBe(TaskStatus::Backlog->value)
        ->and($history->changed_by)->toBe($actor->getKey())
        ->and($history->created_at)->not->toBeNull();
});

it('does not duplicate initial status history when called more than once', function () {
    $task = Task::factory()->create(['status' => TaskStatus::Backlog]);
    $service = app(TaskStatusService::class);

    $first = $service->recordInitialStatus($task);
    $second = $service->recordInitialStatus($task);

    expect($second->getKey())->toBe($first->getKey())
        ->and(TaskStatusHistory::query()->where('task_id', $task->id)->count())->toBe(1);
});

it('treats an unchanged status as a no-op without adding history', function () {
    $task = Task::factory()->create(['status' => TaskStatus::Backlog]);

    $result = app(TaskStatusService::class)->changeStatus($task, TaskStatus::Backlog);

    expect($result->status)->toBe(TaskStatus::Backlog)
        ->and(TaskStatusHistory::query()->where('task_id', $task->id)->count())->toBe(0);
});


it('rejects moving a backlog task to assigned without an assignee', function () {
    $task = Task::factory()->create(['status' => TaskStatus::Backlog]);

    expect(fn () => app(TaskStatusService::class)->changeStatus(
        $task,
        TaskStatus::Assigned
    ))->toThrow(InvalidTaskStatusTransition::class, 'Assign an employee before moving this task to Assigned.');

    expect($task->fresh()->status)->toBe(TaskStatus::Backlog)
        ->and(TaskStatusHistory::query()->where('task_id', $task->id)->count())->toBe(0);
});
