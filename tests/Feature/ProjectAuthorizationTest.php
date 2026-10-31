<?php

use App\Models\Project;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(RolePermissionSeeder::class)->run();
});

function phase3UserWithRole(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

it('allows a super admin to view and edit any project', function () {
    $admin = phase3UserWithRole('Super Admin');
    $manager = phase3UserWithRole('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);

    $this->actingAs($admin)
        ->get(route('projects.show', $project))
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('projects.edit', $project))
        ->assertOk();

    $this->actingAs($admin)
        ->put(route('projects.update', $project), [
            'name' => 'Admin updated project',
            'description' => 'Updated by an administrator.',
            'manager_id' => $manager->id,
            'status' => 'active',
        ])
        ->assertRedirect(route('projects.show', $project));

    expect($project->refresh()->name)->toBe('Admin updated project');
});

it('allows a manager to edit only projects they manage', function () {
    $owner = phase3UserWithRole('Manager');
    $otherManager = phase3UserWithRole('Manager');
    $ownedProject = Project::factory()->create(['manager_id' => $owner->id]);
    $otherProject = Project::factory()->create(['manager_id' => $otherManager->id]);

    $this->actingAs($owner)
        ->get(route('projects.edit', $ownedProject))
        ->assertOk();

    $this->actingAs($owner)
        ->put(route('projects.update', $ownedProject), [
            'name' => 'My updated project',
            'description' => null,
            'start_date' => null,
            'end_date' => null,
            'status' => 'active',
        ])
        ->assertRedirect(route('projects.show', $ownedProject));

    $this->actingAs($owner)
        ->get(route('projects.edit', $otherProject))
        ->assertForbidden();

    $this->actingAs($owner)
        ->put(route('projects.update', $otherProject), [
            'name' => 'Unauthorized update',
            'status' => 'active',
        ])
        ->assertForbidden();

    expect($otherProject->refresh()->name)->not->toBe('Unauthorized update');
});

it('allows managers to view all projects but limits their edit access to owned projects', function () {
    $manager = phase3UserWithRole('Manager');
    $otherManager = phase3UserWithRole('Manager');
    $owned = Project::factory()->create(['manager_id' => $manager->id]);
    $notOwned = Project::factory()->create(['manager_id' => $otherManager->id]);

    $this->actingAs($manager)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertSee($owned->name)
        ->assertSee($notOwned->name);

    $this->actingAs($manager)
        ->get(route('projects.show', $notOwned))
        ->assertOk();
});

it('allows employees to view only projects they belong to', function () {
    $employee = phase3UserWithRole('Employee');
    $manager = phase3UserWithRole('Manager');
    $memberProject = Project::factory()->create(['manager_id' => $manager->id]);
    $unrelatedProject = Project::factory()->create(['manager_id' => $manager->id]);
    $memberProject->members()->attach($employee);

    $this->actingAs($employee)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertSee($memberProject->name)
        ->assertDontSee($unrelatedProject->name);

    $this->actingAs($employee)
        ->get(route('projects.show', $memberProject))
        ->assertOk();

    $this->actingAs($employee)
        ->get(route('projects.show', $unrelatedProject))
        ->assertForbidden();

    $this->actingAs($employee)
        ->get(route('projects.create'))
        ->assertForbidden();
});

it('allows viewers to read all projects but prevents project mutations', function () {
    $viewer = phase3UserWithRole('Viewer');
    $manager = phase3UserWithRole('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);

    $this->actingAs($viewer)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertSee($project->name);

    $this->actingAs($viewer)
        ->get(route('projects.show', $project))
        ->assertOk();

    $this->actingAs($viewer)
        ->get(route('projects.edit', $project))
        ->assertForbidden();

    $this->actingAs($viewer)
        ->post(route('projects.store'), [])
        ->assertForbidden();
});

it('prevents a manager from changing membership on another managers project', function () {
    $manager = phase3UserWithRole('Manager');
    $otherManager = phase3UserWithRole('Manager');
    $employee = phase3UserWithRole('Employee');
    $project = Project::factory()->create(['manager_id' => $otherManager->id]);

    $this->actingAs($manager)
        ->put(route('projects.members.update', $project), [
            'members' => [$employee->id],
        ])
        ->assertForbidden();

    expect($project->members()->exists())->toBeFalse();
});

it('prevents employees from editing projects even when they are members', function () {
    $employee = phase3UserWithRole('Employee');
    $manager = phase3UserWithRole('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);

    $this->actingAs($employee)
        ->get(route('projects.edit', $project))
        ->assertForbidden();

    $this->actingAs($employee)
        ->put(route('projects.members.update', $project), ['members' => []])
        ->assertForbidden();
});
