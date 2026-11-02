<?php

use App\Enums\TaskStatus;
use App\Models\Approval;
use App\Models\Department;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\TimeEntry;
use App\Models\User;
use App\Services\AnalyticsService;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
    Carbon::setTestNow(Carbon::parse('2026-11-02 12:00:00', 'Asia/Kathmandu'));
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function phase11User(string $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->assignRole($role);

    return $user;
}

it('calculates completion, overdue, review, estimated and actual metrics from known data', function (): void {
    $manager = phase11User('Manager');
    $employee = phase11User('Employee');
    $department = Department::create(['name' => 'Engineering']);
    $employee->update(['department_id' => $department->id]);

    $project = Project::factory()->managedBy($manager)->create();
    $project->members()->attach($employee->id);

    $completed = Task::factory()->completed()->create([
        'project_id' => $project->id,
        'estimated_hours' => 8,
    ]);
    DB::table('tasks')->where('id', $completed->id)->update([
        'created_at' => now()->subHours(10)->toDateTimeString(),
        'completed_at' => now()->toDateTimeString(),
    ]);

    $overdue = Task::factory()->inProgress()->create([
        'project_id' => $project->id,
        'estimated_hours' => 2,
        'deadline' => today()->subDay()->toDateString(),
    ]);

    $backlog = Task::factory()->create([
        'project_id' => $project->id,
        'estimated_hours' => 2,
        'deadline' => today()->addDays(2)->toDateString(),
    ]);

    $completed->assignees()->attach($employee->id, ['assigned_by' => $manager->id]);
    $overdue->assignees()->attach($employee->id, ['assigned_by' => $manager->id]);

    TimeEntry::query()->create([
        'task_id' => $completed->id,
        'user_id' => $employee->id,
        'started_at' => now()->subHours(11),
        'ended_at' => now(),
        'break_minutes' => 0,
        'total_minutes' => 660,
    ]);

    $submission = TaskSubmission::query()->create([
        'task_id' => $completed->id,
        'submitted_by' => $employee->id,
        'notes' => 'Ready for review',
        'submitted_at' => now()->subHours(2),
    ]);
    Approval::query()->create([
        'task_submission_id' => $submission->id,
        'reviewer_id' => $manager->id,
        'decision' => 'approved',
        'comment' => 'Approved',
        'reviewed_at' => now(),
    ]);

    DB::table('task_status_history')->insert([
        [
            'task_id' => $completed->id,
            'changed_by' => $employee->id,
            'from_status' => null,
            'to_status' => TaskStatus::Backlog->value,
            'created_at' => now()->subHours(10)->toDateTimeString(),
        ],
        [
            'task_id' => $completed->id,
            'changed_by' => $manager->id,
            'from_status' => TaskStatus::Backlog->value,
            'to_status' => TaskStatus::Assigned->value,
            'created_at' => now()->subHours(9)->toDateTimeString(),
        ],
        [
            'task_id' => $completed->id,
            'changed_by' => $employee->id,
            'from_status' => TaskStatus::Assigned->value,
            'to_status' => TaskStatus::InProgress->value,
            'created_at' => now()->subHours(7)->toDateTimeString(),
        ],
        [
            'task_id' => $completed->id,
            'changed_by' => $employee->id,
            'from_status' => TaskStatus::InProgress->value,
            'to_status' => TaskStatus::UnderReview->value,
            'created_at' => now()->subHours(5)->toDateTimeString(),
        ],
        [
            'task_id' => $completed->id,
            'changed_by' => $manager->id,
            'from_status' => TaskStatus::UnderReview->value,
            'to_status' => TaskStatus::Completed->value,
            'created_at' => now()->toDateTimeString(),
        ],
        [
            'task_id' => $overdue->id,
            'changed_by' => $manager->id,
            'from_status' => TaskStatus::UnderReview->value,
            'to_status' => TaskStatus::ChangesRequired->value,
            'created_at' => now()->subHours(3)->toDateTimeString(),
        ],
    ]);

    $metrics = app(AnalyticsService::class)->taskMetrics(Task::query());

    expect($metrics['total_tasks'])->toBe(3)
        ->and($metrics['completed_tasks'])->toBe(1)
        ->and($metrics['active_tasks'])->toBe(2)
        ->and($metrics['overdue_tasks'])->toBe(1)
        ->and($metrics['completion_rate'])->toBe(33.33)
        ->and($metrics['average_completion_hours'])->toBe(10.0)
        ->and($metrics['average_review_hours'])->toBe(2.0)
        ->and($metrics['estimated_hours'])->toBe(12.0)
        ->and($metrics['actual_hours'])->toBe(11.0)
        ->and($metrics['variance_hours'])->toBe(-1.0)
        ->and($metrics['reopened_tasks'])->toBe(1);

    $inProgressStage = collect($metrics['bottleneck_stages'])
        ->firstWhere('status', TaskStatus::InProgress->value);

    expect($inProgressStage)->not->toBeNull()
        ->and($inProgressStage['average_hours'])->toBe(2.0);
});

it('calculates project progress using task aggregates without per-project counting', function (): void {
    $manager = phase11User('Manager');
    $project = Project::factory()->managedBy($manager)->create();

    Task::factory()->completed()->count(2)->create(['project_id' => $project->id]);
    Task::factory()->inProgress()->create(['project_id' => $project->id]);

    $progress = app(AnalyticsService::class)->projectProgress(Project::query());

    expect($progress)->toHaveCount(1)
        ->and($progress->first()['total_tasks'])->toBe(3)
        ->and($progress->first()['completed_tasks'])->toBe(2)
        ->and($progress->first()['progress'])->toBe(66.7);

    DB::flushQueryLog();
    DB::enableQueryLog();
    app(AnalyticsService::class)->projectProgress(Project::query(), 10);
    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queryCount)->toBe(1);
});

it('scopes manager analytics to projects they manage', function (): void {
    $manager = phase11User('Manager');
    $otherManager = phase11User('Manager');
    $employee = phase11User('Employee');

    $managedProject = Project::factory()->managedBy($manager)->create();
    $otherProject = Project::factory()->managedBy($otherManager)->create();

    Task::factory()->completed()->create(['project_id' => $managedProject->id]);
    Task::factory()->inProgress()->create(['project_id' => $otherProject->id]);

    $data = app(AnalyticsService::class)->managerDashboard($manager);

    expect($data['metrics']['total_tasks'])->toBe(1)
        ->and($data['metrics']['completed_tasks'])->toBe(1)
        ->and($data['cards'][0]['value'])->toBe(1);
});

it('scopes employee dashboard tasks and time totals to the signed-in employee', function (): void {
    $manager = phase11User('Manager');
    $employee = phase11User('Employee');
    $otherEmployee = phase11User('Employee');
    $project = Project::factory()->managedBy($manager)->create();
    $project->members()->attach([$employee->id, $otherEmployee->id]);

    $ownTask = Task::factory()->inProgress()->create([
        'project_id' => $project->id,
        'deadline' => today()->toDateString(),
    ]);
    $ownTask->assignees()->attach($employee->id, ['assigned_by' => $manager->id]);

    $otherTask = Task::factory()->inProgress()->create([
        'project_id' => $project->id,
        'deadline' => today()->toDateString(),
    ]);
    $otherTask->assignees()->attach($otherEmployee->id, ['assigned_by' => $manager->id]);

    TimeEntry::query()->create([
        'task_id' => $ownTask->id,
        'user_id' => $employee->id,
        'started_at' => now()->startOfWeek()->addHours(2),
        'ended_at' => now()->startOfWeek()->addHours(3),
        'break_minutes' => 0,
        'total_minutes' => 60,
    ]);
    TimeEntry::query()->create([
        'task_id' => $otherTask->id,
        'user_id' => $otherEmployee->id,
        'started_at' => now()->startOfWeek()->addHours(4),
        'ended_at' => now()->startOfWeek()->addHours(6),
        'break_minutes' => 0,
        'total_minutes' => 120,
    ]);

    $data = app(AnalyticsService::class)->employeeDashboard($employee);

    expect($data['metrics']['total_tasks'])->toBe(1)
        ->and($data['cards'][0]['value'])->toBe(1)
        ->and($data['cards'][1]['value'])->toBe(1)
        ->and($data['cards'][5]['value'])->toBe('1.00 h')
        ->and($data['upcomingTasks']->pluck('id')->all())->not->toContain($otherTask->id);
});

it('counts department workload as distinct open tasks rather than individual time or productivity scores', function (): void {
    $manager = phase11User('Manager');
    $employeeOne = phase11User('Employee');
    $employeeTwo = phase11User('Employee');
    $department = Department::create(['name' => 'Operations']);
    $employeeOne->update(['department_id' => $department->id]);
    $employeeTwo->update(['department_id' => $department->id]);

    $project = Project::factory()->managedBy($manager)->create();
    $task = Task::factory()->inProgress()->create(['project_id' => $project->id]);
    $task->assignees()->attach([
        $employeeOne->id => ['assigned_by' => $manager->id],
        $employeeTwo->id => ['assigned_by' => $manager->id],
    ]);

    $workload = app(AnalyticsService::class)->departmentWorkload(Task::query());

    expect($workload)->toHaveCount(1)
        ->and((int) $workload->first()->open_tasks)->toBe(1)
        ->and((int) $workload->first()->assigned_people)->toBe(2);
});
