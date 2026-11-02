<?php

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\TimeEntry;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

function analyticsDashboardUser(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

it('calculates system-wide admin metrics', function () {
    $admin = analyticsDashboardUser('Super Admin');
    $manager = analyticsDashboardUser('Manager');
    $project = Project::factory()->managedBy($manager)->active()->create();

    Task::factory()->count(2)->completed()->create([
        'project_id' => $project->id,
        'created_by' => $manager->id,
    ]);

    Task::factory()->inProgress()->create([
        'project_id' => $project->id,
        'created_by' => $manager->id,
    ]);

    Task::factory()->create([
        'project_id' => $project->id,
        'created_by' => $manager->id,
        'status' => TaskStatus::Backlog,
        'deadline' => today()->subDay(),
    ]);

    actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('metrics', function (array $metrics): bool {
            return $metrics['projects_count'] === 1
                && $metrics['active_projects_count'] === 1
                && $metrics['tasks_count'] === 4
                && $metrics['completed_tasks_count'] === 2
                && $metrics['in_progress_tasks_count'] === 1
                && $metrics['overdue_tasks_count'] === 1
                && $metrics['users_count'] === 2
                && $metrics['active_users_count'] === 2;
        });
});

it('limits manager analytics and pending approvals to managed projects', function () {
    $manager = analyticsDashboardUser('Manager');
    $otherManager = analyticsDashboardUser('Manager');

    $managedProject = Project::factory()->managedBy($manager)->create();
    $otherProject = Project::factory()->managedBy($otherManager)->create();

    $managedTask = Task::factory()->inProgress()->create(['project_id' => $managedProject->id]);
    $otherTask = Task::factory()->inProgress()->create(['project_id' => $otherProject->id]);

    TaskSubmission::factory()->create(['task_id' => $managedTask->id]);
    TaskSubmission::factory()->create(['task_id' => $otherTask->id]);

    actingAs($manager)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('metrics', function (array $metrics): bool {
            return $metrics['projects_count'] === 1
                && $metrics['tasks_count'] === 1
                && $metrics['pending_approvals_count'] === 1;
        });
});

it('limits employee task metrics and weekly hours to the employee', function () {
    $manager = analyticsDashboardUser('Manager');
    $employee = analyticsDashboardUser('Employee');
    $otherEmployee = analyticsDashboardUser('Employee');

    $project = Project::factory()->managedBy($manager)->create();
    $project->members()->attach([$employee->id, $otherEmployee->id]);

    $assignedTask = Task::factory()->inProgress()->create(['project_id' => $project->id]);
    $assignedTask->assignees()->attach($employee->id, ['assigned_by' => $manager->id]);

    $otherTask = Task::factory()->completed()->create(['project_id' => $project->id]);
    $otherTask->assignees()->attach($otherEmployee->id, ['assigned_by' => $manager->id]);

    TimeEntry::factory()->create([
        'task_id' => $assignedTask->id,
        'user_id' => $employee->id,
        'started_at' => now()->startOfWeek()->addHours(9),
        'ended_at' => now()->startOfWeek()->addHours(10),
        'break_minutes' => 0,
        'total_minutes' => 60,
    ]);

    TimeEntry::factory()->create([
        'task_id' => $otherTask->id,
        'user_id' => $otherEmployee->id,
        'started_at' => now()->startOfWeek()->addHours(11),
        'ended_at' => now()->startOfWeek()->addHours(12),
        'break_minutes' => 0,
        'total_minutes' => 60,
    ]);

    // An inconsistent assignment outside an Employee's membership must not
    // bypass the same project visibility boundary enforced by TaskPolicy.
    $unrelatedProject = Project::factory()->managedBy($manager)->create();
    $assignedOutsideMembership = Task::factory()->inProgress()->create([
        'project_id' => $unrelatedProject->id,
    ]);
    $assignedOutsideMembership->assignees()->attach($employee->id, ['assigned_by' => $manager->id]);

    actingAs($employee)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('metrics', function (array $metrics): bool {
            return $metrics['projects_count'] === 1
                && $metrics['tasks_count'] === 1
                && $metrics['in_progress_tasks_count'] === 1
                && $metrics['weekly_hours'] === 1.0;
        });
});

it('calculates viewer portfolio metrics without exposing admin-only counts', function () {
    $viewer = analyticsDashboardUser('Viewer');
    $manager = analyticsDashboardUser('Manager');
    $project = Project::factory()->managedBy($manager)->create();

    Task::factory()->count(3)->completed()->create(['project_id' => $project->id]);
    Task::factory()->inProgress()->create(['project_id' => $project->id]);

    $response = actingAs($viewer)->get(route('dashboard'));

    $response->assertOk()
        ->assertViewHas('metrics', function (array $metrics): bool {
            return $metrics['projects_count'] === 1
                && $metrics['tasks_count'] === 4
                && $metrics['completed_tasks_count'] === 3
                && ! array_key_exists('users_count', $metrics)
                && ! array_key_exists('departments_count', $metrics);
        });
});

it('shows project progress based on non-deleted completed tasks', function () {
    $admin = analyticsDashboardUser('Super Admin');
    $manager = analyticsDashboardUser('Manager');
    $project = Project::factory()->managedBy($manager)->create([
        'name' => 'Progress project',
    ]);

    Task::factory()->count(2)->completed()->create(['project_id' => $project->id]);
    Task::factory()->count(2)->inProgress()->create(['project_id' => $project->id]);

    $deletedTask = Task::factory()->completed()->create(['project_id' => $project->id]);
    $deletedTask->delete();

    $response= actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('projects', function ($projects): bool {
            return $projects->firstWhere('name', 'Progress project')?->progress_percent === 50.0;
        });
});
