
<?php

use App\Models\Approval;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskStatusHistory;
use App\Models\TaskSubmission;
use App\Models\TimeEntry;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('prevents hard deleting a project that still has tasks', function () {
    $project = Project::factory()->create();

    Task::factory()->for($project)->create();

    expect(fn() => DB::table('projects')
        ->where('id', $project->id)
        ->delete())->toThrow(QueryException::class);

    expect(DB::table('projects')
        ->where('id', $project->id)
        ->exists())->toBeTrue();
});

it('prevents hard deleting a task that has comments', function () {
    $task = Task::factory()->create();

    TaskComment::factory()->create([
        'task_id' => $task->id,
    ]);

    expect(fn() => DB::table('tasks')
        ->where('id', $task->id)
        ->delete())->toThrow(QueryException::class);
});

it('prevents hard deleting a task that has status history', function () {
    $task = Task::factory()->create();

    TaskStatusHistory::factory()->create([
        'task_id' => $task->id,
    ]);

    expect(fn() => DB::table('tasks')
        ->where('id', $task->id)
        ->delete())->toThrow(QueryException::class);
});

it('prevents hard deleting a task that has submissions', function () {
    $task = Task::factory()->create();

    TaskSubmission::factory()->create([
        'task_id' => $task->id,
    ]);

    expect(fn() => DB::table('tasks')
        ->where('id', $task->id)
        ->delete())->toThrow(QueryException::class);
});

it('prevents hard deleting a task that has time entries', function () {
    $task = Task::factory()->create();

    TimeEntry::factory()->create([
        'task_id' => $task->id,
    ]);

    expect(fn() => DB::table('tasks')
        ->where('id', $task->id)
        ->delete())->toThrow(QueryException::class);
});

it('prevents hard deleting a submission that has approvals', function () {
    $submission = TaskSubmission::factory()->create();

    Approval::factory()->create([
        'task_submission_id' => $submission->id,
    ]);

    expect(fn() => DB::table('task_submissions')
        ->where('id', $submission->id)
        ->delete())->toThrow(QueryException::class);
});
