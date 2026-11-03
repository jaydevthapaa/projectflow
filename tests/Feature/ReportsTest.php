<?php

use App\Enums\TaskStatus;
use App\Models\Department;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Services\Reports\ReportQueryService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

function reportUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create(array_merge(['is_active' => true], $attributes));
    $user->assignRole($role);

    return $user;
}

function reportDepartment(string $name): Department
{
    return Department::query()->create(['name' => $name]);
}

function reportTask(Project $project, array $attributes = []): Task
{
    return Task::factory()->create(array_merge([
        'project_id' => $project->getKey(),
        'status' => TaskStatus::Backlog,
        'deadline' => now()->addDays(5)->toDateString(),
    ], $attributes));
}

it('calculates project totals, overdue tasks and average completion time from known data', function (): void {
    $admin = reportUser('Super Admin');
    $manager = reportUser('Manager');
    $project = Project::factory()->managedBy($manager)->create(['name' => 'Reportable Project']);

    $completed = reportTask($project, [
        'status' => TaskStatus::Completed,
        'deadline' => now()->subDay()->toDateString(),
    ]);
    $completed->forceFill([
        'created_at' => now()->subHours(10)->startOfSecond(),
        'completed_at' => now()->startOfSecond(),
    ])->save();

    reportTask($project, [
        'status' => TaskStatus::InProgress,
        'deadline' => now()->subDay()->toDateString(),
    ]);
    reportTask($project, [
        'status' => TaskStatus::Backlog,
        'deadline' => now()->addDay()->toDateString(),
    ]);

    $row = app(ReportQueryService::class)
        ->projectReport([], $admin)
        ->where('p.id', $project->getKey())
        ->first();

    expect((int) $row->total_tasks)->toBe(3)
        ->and((int) $row->completed_tasks)->toBe(1)
        ->and((int) $row->pending_tasks)->toBe(2)
        ->and((int) $row->overdue_tasks)->toBe(1)
        ->and(round((float) $row->average_completion_hours, 1))->toBe(10.0);
});

it('calculates employee workload and finalized hours from known data', function (): void {
    $admin = reportUser('Super Admin');
    $department = reportDepartment('Operations');
    $manager = reportUser('Manager');
    $employee = reportUser('Employee', ['department_id' => $department->getKey()]);
    $project = Project::factory()->managedBy($manager)->create();
    $project->members()->attach($employee->getKey());

    $active = reportTask($project, ['status' => TaskStatus::InProgress]);
    $completed = reportTask($project, ['status' => TaskStatus::Completed, 'completed_at' => now()]);
    $overdue = reportTask($project, [
        'status' => TaskStatus::Assigned,
        'deadline' => now()->subDay()->toDateString(),
    ]);

    foreach ([$active, $completed, $overdue] as $task) {
        $task->assignees()->attach($employee->getKey());
    }

    TimeEntry::factory()->finalized()->create([
        'task_id' => $active->getKey(),
        'user_id' => $employee->getKey(),
        'started_at' => now()->subHours(3),
        'ended_at' => now(),
        'break_minutes' => 0,
        'total_minutes' => 180,
    ]);

    $row = app(ReportQueryService::class)
        ->employeeWorkloadReport([], $admin)
        ->where('u.id', $employee->getKey())
        ->first();

    expect((int) $row->active_tasks)->toBe(2)
        ->and((int) $row->completed_tasks)->toBe(1)
        ->and((int) $row->overdue_tasks)->toBe(1)
        ->and((float) $row->hours_logged)->toBe(3.0)
        ->and($row->department_name)->toBe('Operations');
});

it('calculates department counts, completion rate and overdue rate', function (): void {
    $admin = reportUser('Super Admin');
    $department = reportDepartment('Finance');
    $manager = reportUser('Manager');
    $employee = reportUser('Employee', ['department_id' => $department->getKey()]);
    $project = Project::factory()->managedBy($manager)->create();
    $project->members()->attach($employee->getKey());

    $completed = reportTask($project, [
        'status' => TaskStatus::Completed,
        'completed_at' => now(),
    ]);
    $overdue = reportTask($project, [
        'status' => TaskStatus::InProgress,
        'deadline' => now()->subDay()->toDateString(),
    ]);
    $completed->assignees()->attach($employee->getKey());
    $overdue->assignees()->attach($employee->getKey());

    $row = app(ReportQueryService::class)
        ->departmentReport([], $admin)
        ->where('d.id', $department->getKey())
        ->first();

    expect((int) $row->employees_count)->toBe(1)
        ->and((int) $row->projects_count)->toBe(1)
        ->and((int) $row->total_tasks)->toBe(2)
        ->and((int) $row->completed_tasks)->toBe(1)
        ->and((int) $row->overdue_tasks)->toBe(1)
        ->and((float) $row->completion_rate)->toBe(50.0)
        ->and((float) $row->overdue_rate)->toBe(50.0);
});

it('applies date, project and department filters to report metrics', function (): void {
    $admin = reportUser('Super Admin');
    $department = reportDepartment('Engineering');
    $manager = reportUser('Manager');
    $employee = reportUser('Employee', ['department_id' => $department->getKey()]);
    $project = Project::factory()->managedBy($manager)->create(['name' => 'Filtered Project']);
    $otherProject = Project::factory()->managedBy($manager)->create(['name' => 'Other Project']);
    $project->members()->attach($employee->getKey());

    $included = reportTask($project, ['status' => TaskStatus::Completed, 'completed_at' => now()]);
    $included->assignees()->attach($employee->getKey());
    $included->forceFill(['created_at' => now()->subDays(2)])->save();

    $outsideRange = reportTask($project, ['status' => TaskStatus::InProgress]);
    $outsideRange->assignees()->attach($employee->getKey());
    $outsideRange->forceFill(['created_at' => now()->subMonths(2)])->save();

    reportTask($otherProject, ['status' => TaskStatus::Completed, 'completed_at' => now()]);

    $filters = [
        'date_from' => now()->subDays(7)->toDateString(),
        'date_to' => now()->toDateString(),
        'project_id' => $project->getKey(),
        'department_id' => $department->getKey(),
    ];

    $projectRow = app(ReportQueryService::class)->projectReport($filters, $admin)->first();
    $employeeRow = app(ReportQueryService::class)->employeeWorkloadReport($filters, $admin)->first();

    expect($projectRow->project_name)->toBe('Filtered Project')
        ->and((int) $projectRow->total_tasks)->toBe(1)
        ->and((int) $employeeRow->active_tasks)->toBe(0)
        ->and((int) $employeeRow->completed_tasks)->toBe(1);
});

it('limits manager reports to projects they manage', function (): void {
    $managerA = reportUser('Manager');
    $managerB = reportUser('Manager');
    $ownProject = Project::factory()->managedBy($managerA)->create(['name' => 'Manager A Project']);
    $otherProject = Project::factory()->managedBy($managerB)->create(['name' => 'Manager B Confidential Project']);
    reportTask($ownProject);
    reportTask($otherProject);

    actingAs($managerA)
        ->get(route('reports.projects'))
        ->assertOk()
        ->assertSee('Manager A Project')
        ->assertDontSee('Manager B Confidential Project');
});

it('does not return another managers project when it is selected directly in a report filter', function (): void {
    $managerA = reportUser('Manager');
    $managerB = reportUser('Manager');
    $otherProject = Project::factory()->managedBy($managerB)->create(['name' => 'Hidden Project']);

    actingAs($managerA)
        ->get(route('reports.projects', ['project_id' => $otherProject->getKey()]))
        ->assertOk()
        ->assertDontSee('Hidden Project');
});

it('restricts manager employee workload to employees who belong to their project scope', function (): void {
    $managerA = reportUser('Manager');
    $managerB = reportUser('Manager');
    $employeeA = reportUser('Employee');
    $employeeB = reportUser('Employee');
    $projectA = Project::factory()->managedBy($managerA)->create();
    $projectB = Project::factory()->managedBy($managerB)->create();
    $projectA->members()->attach($employeeA->getKey());
    $projectB->members()->attach($employeeB->getKey());

    actingAs($managerA)
        ->get(route('reports.employees'))
        ->assertOk()
        ->assertSee($employeeA->name)
        ->assertDontSee($employeeB->name);
});

it('allows viewers to open reports but denies employees and users without report permission', function (): void {
    $viewer = reportUser('Viewer');
    $employee = reportUser('Employee');
    $unprivileged = User::factory()->create(['is_active' => true]);

    actingAs($viewer)->get(route('reports.index'))->assertOk();
    actingAs($employee)->get(route('reports.index'))->assertForbidden();
    actingAs($unprivileged)->get(route('reports.index'))->assertForbidden();
});

it('preserves report filters across pagination', function (): void {
    $admin = reportUser('Super Admin');
    $department = reportDepartment('Customer Support');
    $manager = reportUser('Manager', ['department_id' => $department->getKey()]);

    foreach (range(1, 30) as $number) {
        Project::factory()->managedBy($manager)->create([
            'name' => 'Pagination Project '.$number,
        ]);
    }

    actingAs($admin)
        ->get(route('reports.projects', [
            'department_id' => $department->getKey(),
            'date_from' => now()->subDay()->toDateString(),
        ]))
        ->assertOk()
        ->assertSee('department_id='.$department->getKey(), false)
        ->assertSee('date_from=', false)
        ->assertSee('Next');
});

it('allows viewers to export reports as read-only downloads', function (): void {
    $viewer = reportUser('Viewer');

    actingAs($viewer)
        ->get(route('reports.export', ['report' => 'projects', 'format' => 'csv']))
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
});
