<?php

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('associates a project with its manager', function () {
    $manager = User::factory()->create();

    $project = Project::create([
        'name' => 'Project Alpha',
        'description' => 'Test project',
        'manager_id' => $manager->id,
        'status' => 'planning',
    ]);

    expect($project->manager->is($manager))->toBeTrue();
    expect($manager->managedProjects->contains($project))->toBeTrue();
});

it('supports project membership in both directions', function () {
    $manager = User::factory()->create();
    $member = User::factory()->create();

    $project = Project::create([
        'name' => 'Project Beta',
        'manager_id' => $manager->id,
        'status' => 'planning',
    ]);

    $project->members()->attach($member->id);

    expect($project->members)->toHaveCount(1);
    expect($project->members->first()->is($member))->toBeTrue();
    expect($member->projects->contains($project))->toBeTrue();

    $membership = ProjectMember::query()
        ->where('project_id', $project->id)
        ->where('user_id', $member->id)
        ->firstOrFail();

    expect($membership->project->is($project))->toBeTrue();
    expect($membership->user->is($member))->toBeTrue();
});

it('prevents duplicate project memberships', function () {
    $member = User::factory()->create();

    $project = Project::create([
        'name' => 'Project Gamma',
        'status' => 'planning',
    ]);

    $project->members()->attach($member->id);

    expect(
        fn() => $project->members()->attach($member->id)
    )->toThrow(QueryException::class);
});
