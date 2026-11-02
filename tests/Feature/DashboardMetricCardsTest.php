<?php

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

function metricCardUser(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

it('renders dashboard metric cards as full accessible links', function (): void {
    $scenarios = [
        'Super Admin' => [
            route('projects.index'),
            route('tasks.index'),
            route('tasks.index', ['status' => 'completed']),
            route('tasks.index', ['overdue' => 1]),
            route('admin.users.index', ['status' => 'active']),
            route('admin.departments.index'),
            route('approvals.pending'),
        ],

        'Manager' => [
            route('projects.index', ['status' => 'active']),
            route('approvals.pending'),
        ],

        'Employee' => [
            route('tasks.index', ['status' => 'in_progress']),
            route('tasks.index', ['status' => 'changes_required']),
            route('my-time'),
        ],

        'Viewer' => [
            route('projects.index', ['status' => 'active']),
            route('tasks.index', ['status' => 'in_progress']),
        ],
    ];

    foreach ($scenarios as $role => $expectedLinks) {
        $user = metricCardUser($role);

        $response = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();

        foreach ($expectedLinks as $url) {
            $response->assertSee('href="' . $url . '"', false);
        }
    }
});

it('filters the task index to overdue non-completed tasks when requested from the dashboard', function (): void {
    $admin = metricCardUser('Super Admin');
    $manager = metricCardUser('Manager');
    $project = Project::factory()->managedBy($manager)->create();

    $overdueTask = Task::factory()->create([
        'project_id' => $project->id,
        'title' => 'Overdue active task',
        'status' => TaskStatus::InProgress,
        'deadline' => today()->subDay(),
    ]);

    Task::factory()->completed()->create([
        'project_id' => $project->id,
        'title' => 'Completed past-deadline task',
        'deadline' => today()->subDay(),
    ]);

    Task::factory()->inProgress()->create([
        'project_id' => $project->id,
        'title' => 'Future task',
        'deadline' => today()->addDay(),
    ]);

    $this->actingAs($admin)
        ->get(route('tasks.index', ['overdue' => 1]))
        ->assertOk()
        ->assertSee($overdueTask->title)
        ->assertDontSee('Completed past-deadline task')
        ->assertDontSee('Future task')
        ->assertSee('Overdue only');
});

it('filters the user management page to active users when opened from the dashboard', function (): void {
    $admin = metricCardUser('Super Admin');
    $activeUser = User::factory()->create([
        'name' => 'Active dashboard user',
        'is_active' => true,
    ]);
    $inactiveUser = User::factory()->create([
        'name' => 'Inactive dashboard user',
        'is_active' => false,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['status' => 'active']))
        ->assertOk()
        ->assertSee($activeUser->name)
        ->assertDontSee($inactiveUser->name)
        ->assertSee('Active users');
});
