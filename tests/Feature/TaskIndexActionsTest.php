<?php

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(RolePermissionSeeder::class)->run();
});

function taskIndexActionsUser(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

it('shows view edit and archive actions to a super admin', function () {
    $admin = taskIndexActionsUser('Super Admin');
    $manager = taskIndexActionsUser('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $task = Task::factory()->create(['project_id' => $project->id]);

    actingAs($admin)
        ->get(route('tasks.index'))
        ->assertOk()
        ->assertSee('View')
        ->assertSee('Edit')
        ->assertSee('Archive');
});

it('shows edit but not archive for a manager on a task in their project', function () {
    $manager = taskIndexActionsUser('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $task = Task::factory()->create(['project_id' => $project->id]);

    actingAs($manager)
        ->get(route('tasks.index'))
        ->assertOk()
        ->assertSee('Edit')
        ->assertDontSee('Archive');
});

it('does not show edit or archive actions to employees and viewers', function () {
    $manager = taskIndexActionsUser('Manager');
    $employee = taskIndexActionsUser('Employee');
    $viewer = taskIndexActionsUser('Viewer');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);
    $task = Task::factory()->create(['project_id' => $project->id]);
    $task->assignees()->attach($employee, ['assigned_by' => $manager->id]);

    foreach ([$employee, $viewer] as $user) {
        actingAs($user)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee(route('tasks.show', $task))
            ->assertDontSee(route('tasks.edit', $task))
            ->assertDontSee('Edit')
            ->assertDontSee('Archive');
    }
});
