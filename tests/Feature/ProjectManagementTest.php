<?php

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(RolePermissionSeeder::class)->run();
});

function projectPhase3User(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

it('allows a manager to create a project and assigns that manager automatically', function () {
    $manager = projectPhase3User('Manager');
    $employee = projectPhase3User('Employee');

    $this->actingAs($manager)
        ->post(route('projects.store'), [
            'name' => 'Operations Improvement',
            'description' => 'Improve internal workflows.',
            'manager_id' => 999999,
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-01',
            'status' => ProjectStatus::Planning->value,
            'members' => [$employee->id],
        ])
        ->assertSessionHasNoErrors();

    $project = Project::query()->where('name', 'Operations Improvement')->firstOrFail();

    expect($project->manager_id)->toBe($manager->id)
        ->and($project->members()->whereKey($employee->id)->exists())->toBeTrue();
});

it('allows a super admin to create a project for an active manager', function () {
    $admin = projectPhase3User('Super Admin');
    $manager = projectPhase3User('Manager');

    $this->actingAs($admin)
        ->post(route('projects.store'), [
            'name' => 'Administrator-created project',
            'manager_id' => $manager->id,
            'start_date' => null,
            'end_date' => null,
            'status' => 'active',
            'members' => [],
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('projects', [
        'name' => 'Administrator-created project',
        'manager_id' => $manager->id,
        'status' => 'active',
    ]);
});

it('rejects a project manager who is not assigned the manager role', function () {
    $admin = projectPhase3User('Super Admin');
    $employee = projectPhase3User('Employee');

    $this->actingAs($admin)
        ->from(route('projects.create'))
        ->post(route('projects.store'), [
            'name' => 'Invalid manager project',
            'manager_id' => $employee->id,
            'status' => 'planning',
            'members' => [],
        ])
        ->assertSessionHasErrors('manager_id');

    $this->assertDatabaseMissing('projects', [
        'name' => 'Invalid manager project',
    ]);
});

it('rejects invalid project date ranges', function () {
    $manager = projectPhase3User('Manager');

    $this->actingAs($manager)
        ->from(route('projects.create'))
        ->post(route('projects.store'), [
            'name' => 'Invalid date project',
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-01',
            'status' => 'planning',
            'members' => [],
        ])
        ->assertSessionHasErrors('end_date');

    $this->assertDatabaseMissing('projects', [
        'name' => 'Invalid date project',
    ]);
});

it('rejects inactive users and non-employees as project members', function () {
    $manager = projectPhase3User('Manager');
    $viewer = projectPhase3User('Viewer');

    $this->actingAs($manager)
        ->from(route('projects.create'))
        ->post(route('projects.store'), [
            'name' => 'Invalid membership project',
            'status' => 'planning',
            'members' => [$viewer->id],
        ])
        ->assertSessionHasErrors('members');

    $this->assertDatabaseMissing('projects', [
        'name' => 'Invalid membership project',
    ]);
});

it('allows an authorized manager to add and remove project members', function () {
    $manager = projectPhase3User('Manager');
    $employeeOne = projectPhase3User('Employee');
    $employeeTwo = projectPhase3User('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employeeOne);

    $this->actingAs($manager)
        ->put(route('projects.members.update', $project), [
            'members' => [$employeeTwo->id],
        ])
        ->assertRedirect(route('projects.show', ['project' => $project, 'tab' => 'members']));

    expect($project->members()->whereKey($employeeOne->id)->exists())->toBeFalse()
        ->and($project->members()->whereKey($employeeTwo->id)->exists())->toBeTrue();
});

it('allows a super admin to manage members on any project', function () {
    $admin = projectPhase3User('Super Admin');
    $manager = projectPhase3User('Manager');
    $employee = projectPhase3User('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);

    $this->actingAs($admin)
        ->put(route('projects.members.update', $project), [
            'members' => [$employee->id],
        ])
        ->assertRedirect(route('projects.show', ['project' => $project, 'tab' => 'members']));

    expect($project->members()->whereKey($employee->id)->exists())->toBeTrue();
});

it('allows a super admin to reassign a project manager', function () {
    $admin = projectPhase3User('Super Admin');
    $managerOne = projectPhase3User('Manager');
    $managerTwo = projectPhase3User('Manager');
    $project = Project::factory()->create(['manager_id' => $managerOne->id]);

    $this->actingAs($admin)
        ->put(route('projects.update', $project), [
            'name' => $project->name,
            'description' => $project->description,
            'manager_id' => $managerTwo->id,
            'start_date' => null,
            'end_date' => null,
            'status' => $project->status->value,
        ])
        ->assertRedirect(route('projects.show', $project));

    expect($project->refresh()->manager_id)->toBe($managerTwo->id);
});

it('prevents a manager from changing project ownership through a crafted request', function () {
    $manager = projectPhase3User('Manager');
    $otherManager = projectPhase3User('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);

    $this->actingAs($manager)
        ->put(route('projects.update', $project), [
            'name' => 'Attempted ownership transfer',
            'manager_id' => $otherManager->id,
            'start_date' => $project->start_date->toDateString(),
            'end_date' => $project->end_date->toDateString(),
            'status' => $project->status->value,
        ])
        ->assertSessionHasErrors('manager_id');

    expect($project->refresh()->manager_id)->toBe($manager->id);
});

it('allows only a super admin to archive a project', function () {
    $manager = projectPhase3User('Manager');
    $admin = projectPhase3User('Super Admin');
    $project = Project::factory()->create(['manager_id' => $manager->id]);

    $this->actingAs($manager)
        ->delete(route('projects.destroy', $project))
        ->assertForbidden();

    $this->actingAs($admin)
        ->delete(route('projects.destroy', $project))
        ->assertRedirect(route('projects.index'));

    $this->assertSoftDeleted('projects', ['id' => $project->id]);
});
