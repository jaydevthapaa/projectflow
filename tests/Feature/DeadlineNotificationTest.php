<?php

use App\Enums\TaskStatus;
use App\Events\TaskDeadlineApproaching;
use App\Events\TaskOverdue;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskDeadlineReminder;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Event;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

function phase8DeadlineScenario(string $deadline, TaskStatus $status = TaskStatus::InProgress): array
{
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('Manager');
    $employee = User::factory()->create(['is_active' => true]);
    $employee->assignRole('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);
    $task = Task::factory()->create([
        'project_id' => $project->id,
        'deadline' => $deadline,
        'status' => $status,
    ]);
    $task->assignees()->attach($employee->id, ['assigned_by' => $manager->id]);

    return compact('manager', 'employee', 'project', 'task');
}

it('queues approaching-deadline reminders once per recipient even when the command runs repeatedly', function (): void {
    Event::fake([TaskDeadlineApproaching::class]);
    $this->travelTo(now()->startOfDay()->addHours(8));
    ['manager' => $manager, 'employee' => $employee, 'task' => $task] = phase8DeadlineScenario(today()->toDateString());

    $this->artisan('tasks:notify-deadlines-approaching')->assertExitCode(0);
    $this->artisan('tasks:notify-deadlines-approaching')->assertExitCode(0);

    expect(TaskDeadlineReminder::query()
        ->where('task_id', $task->id)
        ->where('reminder_type', 'upcoming')
        ->count())->toBe(2);

    Event::assertDispatchedTimes(TaskDeadlineApproaching::class, 2);
    Event::assertDispatched(TaskDeadlineApproaching::class, fn (TaskDeadlineApproaching $event): bool =>
        $event->task->is($task) && $event->recipient->is($manager)
    );
    Event::assertDispatched(TaskDeadlineApproaching::class, fn (TaskDeadlineApproaching $event): bool =>
        $event->task->is($task) && $event->recipient->is($employee)
    );
});

it('queues overdue reminders once per recipient and excludes completed tasks', function (): void {
    Event::fake([TaskOverdue::class]);
    $this->travelTo(now()->startOfDay()->addHours(8));
    ['manager' => $manager, 'employee' => $employee, 'task' => $task] = phase8DeadlineScenario(today()->subDay()->toDateString());
    $completed = Task::factory()->completed()->create([
        'project_id' => $task->project_id,
        'deadline' => today()->subDays(2)->toDateString(),
    ]);

    $this->artisan('tasks:notify-overdue')->assertExitCode(0);
    $this->artisan('tasks:notify-overdue')->assertExitCode(0);

    expect(TaskDeadlineReminder::query()
        ->where('task_id', $task->id)
        ->where('reminder_type', 'overdue')
        ->count())->toBe(2)
        ->and(TaskDeadlineReminder::query()->where('task_id', $completed->id)->count())->toBe(0);

    Event::assertDispatchedTimes(TaskOverdue::class, 2);
    Event::assertDispatched(TaskOverdue::class, fn (TaskOverdue $event): bool =>
        $event->task->is($task) && $event->recipient->is($manager)
    );
    Event::assertDispatched(TaskOverdue::class, fn (TaskOverdue $event): bool =>
        $event->task->is($task) && $event->recipient->is($employee)
    );
});

it('does not send an approaching reminder when the date-only deadline is more than 24 hours away', function (): void {
    Event::fake([TaskDeadlineApproaching::class]);
    $this->travelTo(now()->startOfDay()->addHours(8));
    $tomorrow = today()->addDay()->toDateString();
    ['task' => $task] = phase8DeadlineScenario($tomorrow);

    $this->artisan('tasks:notify-deadlines-approaching')->assertExitCode(0);

    expect(TaskDeadlineReminder::query()->where('task_id', $task->id)->count())->toBe(0);
    Event::assertNotDispatched(TaskDeadlineApproaching::class);
});
