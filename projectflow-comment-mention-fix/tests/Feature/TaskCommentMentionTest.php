<?php

use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(RolePermissionSeeder::class)->run();
});

it('parses and stores mentions for active project participants only', function () {
    $manager = User::factory()->create([
        'name' => 'Project Manager',
        'email' => 'manager@example.com',
        'is_active' => true,
    ]);
    $manager->assignRole('Manager');

    $employee = User::factory()->create([
        'name' => 'Project Employee',
        'email' => 'employee@example.com',
        'is_active' => true,
    ]);
    $employee->assignRole('Employee');

    $outsider = User::factory()->create([
        'email' => 'outsider@example.com',
        'is_active' => true,
    ]);
    $outsider->assignRole('Employee');

    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);
    $task = Task::factory()->create(['project_id' => $project->id]);

    $this->actingAs($employee)->post(route('tasks.comments.store', $task), [
        'body' => 'Please review this, @manager@example.com and @employee@example.com. Do not notify @outsider@example.com.',
    ])->assertRedirect(route('tasks.show', $task).'#comments');

    $comment = TaskComment::query()->firstOrFail();
    $mentionedIds = $comment->mentions->pluck('mentioned_user_id')->all();
    expect($comment->mentions)->toHaveCount(2);
    expect($mentionedIds)->toContain($manager->id);
    expect($mentionedIds)->toContain($employee->id);
    expect($mentionedIds)->not->toContain($outsider->id);
});

it('does not create duplicate mention records for repeated email mentions', function () {
    $manager = User::factory()->create([
        'email' => 'manager@example.com',
        'is_active' => true,
    ]);
    $manager->assignRole('Manager');
    $employee = User::factory()->create([
        'email' => 'employee@example.com',
        'is_active' => true,
    ]);
    $employee->assignRole('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);
    $task = Task::factory()->create(['project_id' => $project->id]);

    $this->actingAs($employee)->post(route('tasks.comments.store', $task), [
        'body' => '@manager@example.com please review. Again, @manager@example.com.',
    ])->assertRedirect();

    $comment = TaskComment::query()->firstOrFail();
    expect($comment->mentions)->toHaveCount(1)
        ->and($comment->mentions->first()->mentioned_user_id)->toBe($manager->id);
});

it('does not resolve mentions for inactive users', function () {
    $manager = User::factory()->create([
        'email' => 'manager@example.com',
        'is_active' => true,
    ]);
    $manager->assignRole('Manager');
    $employee = User::factory()->create([
        'email' => 'employee@example.com',
        'is_active' => true,
    ]);
    $employee->assignRole('Employee');
    $inactive = User::factory()->create([
        'email' => 'inactive@example.com',
        'is_active' => false,
    ]);
    $inactive->assignRole('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach([$employee->id, $inactive->id]);
    $task = Task::factory()->create(['project_id' => $project->id]);

    $this->actingAs($employee)->post(route('tasks.comments.store', $task), [
        'body' => 'Please check, @inactive@example.com.',
    ])->assertRedirect();

    expect(TaskComment::query()->firstOrFail()->mentions)->toHaveCount(0);
});

it('allows ordinary comments without mentions and logs an empty mention list', function () {
    $manager = User::factory()->create([
        'email' => 'manager@example.com',
        'is_active' => true,
    ]);
    $manager->assignRole('Manager');

    $employee = User::factory()->create([
        'email' => 'employee@example.com',
        'is_active' => true,
    ]);
    $employee->assignRole('Employee');

    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);
    $task = Task::factory()->create(['project_id' => $project->id]);

    $this->actingAs($employee)
        ->post(route('tasks.comments.store', $task), [
            'body' => 'The implementation is progressing well. No mention is needed.',
        ])
        ->assertRedirect(route('tasks.show', $task).'#comments')
        ->assertSessionHasNoErrors();

    $comment = TaskComment::query()->firstOrFail();
    $activity = ActivityLog::query()->where('action', 'task.comment_added')->firstOrFail();

    expect($comment->mentions)->toHaveCount(0)
        ->and($activity->properties['mentioned_user_ids'])->toBe([]);
});

it('shows a validation alert when an email mention is missing its leading at sign', function () {
    $manager = User::factory()->create([
        'email' => 'manager@example.com',
        'is_active' => true,
    ]);
    $manager->assignRole('Manager');

    $employee = User::factory()->create([
        'email' => 'employee@example.com',
        'is_active' => true,
    ]);
    $employee->assignRole('Employee');

    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);
    $task = Task::factory()->create(['project_id' => $project->id]);

    $this->actingAs($employee)
        ->from(route('tasks.show', $task))
        ->post(route('tasks.comments.store', $task), [
            'body' => 'Please review this, manager@example.com.',
        ])
        ->assertRedirect(route('tasks.show', $task))
        ->assertSessionHasErrors([
            'body' => 'To mention a project member, start the email address with a single @. Example: @employee@example.com.',
        ]);

    expect(TaskComment::query()->count())->toBe(0);
});

it('rejects a doubled at sign in a mention', function () {
    $manager = User::factory()->create([
        'email' => 'manager@example.com',
        'is_active' => true,
    ]);
    $manager->assignRole('Manager');

    $employee = User::factory()->create([
        'email' => 'employee@example.com',
        'is_active' => true,
    ]);
    $employee->assignRole('Employee');

    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);
    $task = Task::factory()->create(['project_id' => $project->id]);

    $this->actingAs($employee)
        ->from(route('tasks.show', $task))
        ->post(route('tasks.comments.store', $task), [
            'body' => 'Please review this, @@manager@example.com.',
        ])
        ->assertRedirect(route('tasks.show', $task))
        ->assertSessionHasErrors('body');

    expect(TaskComment::query()->count())->toBe(0);
});

