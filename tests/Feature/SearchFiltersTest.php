<?php

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Department;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

function phase10FilterUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create(['is_active' => true, ...$attributes]);
    $user->assignRole($role);

    return $user;
}

it('filters projects by department, member, status and start date while preserving query parameters', function (): void {
    $department = Department::query()->create(['name' => 'Research']);
    $otherDepartment = Department::query()->create(['name' => 'Finance']);
    $manager = phase10FilterUser('Manager', ['department_id' => $otherDepartment->getKey()]);
    $employee = phase10FilterUser('Employee', ['department_id' => $department->getKey()]);
    $unrelatedEmployee = phase10FilterUser('Employee', ['department_id' => $otherDepartment->getKey()]);

    $matching = Project::factory()->create([
        'manager_id' => $manager->getKey(),
        'name' => 'Filtered Research Project',
        'status' => ProjectStatus::Active,
        'start_date' => '2026-09-10',
    ]);
    $matching->members()->attach($employee);

    $wrongDepartment = Project::factory()->create([
        'manager_id' => $manager->getKey(),
        'name' => 'Filtered Finance Project',
        'status' => ProjectStatus::Active,
        'start_date' => '2026-09-10',
    ]);
    $wrongDepartment->members()->attach($unrelatedEmployee);

    $wrongDate = Project::factory()->create([
        'manager_id' => $manager->getKey(),
        'name' => 'Filtered Old Project',
        'status' => ProjectStatus::Active,
        'start_date' => '2026-07-10',
    ]);
    $wrongDate->members()->attach($employee);

    $this->actingAs($manager)
        ->get(route('projects.index', [
            'department_id' => $department->getKey(),
            'employee_id' => $employee->getKey(),
            'status' => ProjectStatus::Active->value,
            'start_date_from' => '2026-09-01',
            'start_date_to' => '2026-09-30',
        ]))
        ->assertOk()
        ->assertSee('Filtered Research Project')
        ->assertDontSee('Filtered Finance Project')
        ->assertDontSee('Filtered Old Project');
});

it('filters tasks by project, assigned employee, department, status, priority and deadline range', function (): void {
    $department = Department::query()->create(['name' => 'Engineering']);
    $manager = phase10FilterUser('Manager');
    $employee = phase10FilterUser('Employee', ['department_id' => $department->getKey()]);
    $otherEmployee = phase10FilterUser('Employee');

    $project = Project::factory()->create(['manager_id' => $manager->getKey()]);
    $otherProject = Project::factory()->create(['manager_id' => $manager->getKey()]);
    $project->members()->attach([$employee->getKey(), $otherEmployee->getKey()]);
    $otherProject->members()->attach($employee);

    $matching = Task::factory()->create([
        'project_id' => $project->getKey(),
        'title' => 'Filtered Matching Task',
        'status' => TaskStatus::InProgress,
        'priority' => TaskPriority::High,
        'deadline' => '2026-11-12',
    ]);
    $matching->assignees()->attach($employee, ['assigned_by' => $manager->getKey()]);

    $wrongAssignee = Task::factory()->create([
        'project_id' => $project->getKey(),
        'title' => 'Filtered Other Assignee Task',
        'status' => TaskStatus::InProgress,
        'priority' => TaskPriority::High,
        'deadline' => '2026-11-12',
    ]);
    $wrongAssignee->assignees()->attach($otherEmployee, ['assigned_by' => $manager->getKey()]);

    $wrongDeadline = Task::factory()->create([
        'project_id' => $project->getKey(),
        'title' => 'Filtered Wrong Deadline Task',
        'status' => TaskStatus::InProgress,
        'priority' => TaskPriority::High,
        'deadline' => '2026-12-12',
    ]);
    $wrongDeadline->assignees()->attach($employee, ['assigned_by' => $manager->getKey()]);

    $wrongPriority = Task::factory()->create([
        'project_id' => $project->getKey(),
        'title' => 'Filtered Wrong Priority Task',
        'status' => TaskStatus::InProgress,
        'priority' => TaskPriority::Low,
        'deadline' => '2026-11-12',
    ]);
    $wrongPriority->assignees()->attach($employee, ['assigned_by' => $manager->getKey()]);

    $this->actingAs($manager)
        ->get(route('tasks.index', [
            'project_id' => $project->getKey(),
            'department_id' => $department->getKey(),
            'employee_id' => $employee->getKey(),
            'status' => TaskStatus::InProgress->value,
            'priority' => TaskPriority::High->value,
            'deadline_from' => '2026-11-01',
            'deadline_to' => '2026-11-30',
        ]))
        ->assertOk()
        ->assertSee('Filtered Matching Task')
        ->assertDontSee('Filtered Other Assignee Task')
        ->assertDontSee('Filtered Wrong Deadline Task')
        ->assertDontSee('Filtered Wrong Priority Task');
});

it('does not let an employee bypass project visibility by supplying another project filter', function (): void {
    $manager = phase10FilterUser('Manager');
    $employee = phase10FilterUser('Employee');
    $ownProject = Project::factory()->create(['manager_id' => $manager->getKey()]);
    $secretProject = Project::factory()->create(['manager_id' => $manager->getKey()]);
    $ownProject->members()->attach($employee);

    $ownTask = Task::factory()->create([
        'project_id' => $ownProject->getKey(),
        'title' => 'Employee Visible Filter Task',
    ]);
    $secretTask = Task::factory()->create([
        'project_id' => $secretProject->getKey(),
        'title' => 'Employee Secret Filter Task',
    ]);

    $this->actingAs($employee)
        ->get(route('tasks.index', ['project_id' => $secretProject->getKey()]))
        ->assertOk()
        ->assertDontSee($secretTask->title)
        ->assertDontSee($ownTask->title);

    $this->actingAs($employee)
        ->get(route('projects.index', ['employee_id' => $employee->getKey()]))
        ->assertOk()
        ->assertSee($ownProject->name)
        ->assertDontSee($secretProject->name);
});

it('keeps task and project filters in pagination links', function (): void {
    $manager = phase10FilterUser('Manager');

    for ($index = 1; $index <= 12; $index++) {
        Project::factory()->create([
            'manager_id' => $manager->getKey(),
            'status' => ProjectStatus::Active,
            'name' => 'Pagination Project '.$index,
        ]);
    }

    $this->actingAs($manager)
        ->get(route('projects.index', ['status' => ProjectStatus::Active->value]))
        ->assertOk()
        ->assertSee('status=active', false);

    $project = Project::query()->where('manager_id', $manager->getKey())->firstOrFail();
    for ($index = 1; $index <= 13; $index++) {
        Task::factory()->create([
            'project_id' => $project->getKey(),
            'status' => TaskStatus::InProgress,
        ]);
    }

    $this->actingAs($manager)
        ->get(route('tasks.index', [
            'project_id' => $project->getKey(),
            'status' => TaskStatus::InProgress->value,
        ]))
        ->assertOk()
        ->assertSee('project_id='.$project->getKey(), false)
        ->assertSee('status=in_progress', false);
});
