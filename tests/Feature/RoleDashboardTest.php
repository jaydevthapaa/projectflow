<?php

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

function dashboardUser(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

it('renders the appropriate dashboard for each supported role', function (string $role) {
    $user = dashboardUser($role);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewIs('dashboard')
        ->assertViewHas('dashboardRole', $role);
})->with([
    'Super Admin',
    'Manager',
    'Employee',
    'Viewer',
]);

it('does not expose the dashboard to users without a supported role', function () {
    $user = User::factory()->create(['is_active' => true]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertForbidden();
});

it('does not include another manager projects in the manager dashboard', function () {
    $manager = dashboardUser('Manager');
    $otherManager = dashboardUser('Manager');

    $managedProject = Project::factory()->managedBy($manager)->create([
        'name' => 'My managed project',
    ]);
    Project::factory()->managedBy($otherManager)->create([
        'name' => 'Another manager project',
    ]);

    $this->actingAs($manager)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('My managed project')
        ->assertDontSee('Another manager project');
});

it('limits employee dashboard projects to projects they belong to', function () {
    $manager = dashboardUser('Manager');
    $employee = dashboardUser('Employee');
    $otherManager = dashboardUser('Manager');

    $memberProject = Project::factory()->managedBy($manager)->create([
        'name' => 'Employee project',
    ]);
    $memberProject->members()->attach($employee);

    Project::factory()->managedBy($otherManager)->create([
        'name' => 'Unrelated project',
    ]);

    $this->actingAs($employee)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Employee project')
        ->assertDontSee('Unrelated project');
});

it('renders viewer dashboard as a read-only portfolio overview', function () {
    $viewer = dashboardUser('Viewer');
    $manager = dashboardUser('Manager');

    $project = Project::factory()->managedBy($manager)->create([
        'name' => 'Portfolio project',
    ]);
    Task::factory()->create(['project_id' => $project->id, 'title' => 'Portfolio task']);

    $this->actingAs($viewer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Portfolio project')
        ->assertSee('Portfolio task')
        ->assertDontSee("This week's time")
        ->assertViewHas('dashboardRole', 'Viewer');
});
