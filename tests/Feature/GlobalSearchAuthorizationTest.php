<?php

use App\Models\Department;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Models\TaskSubmission;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

function phase10SearchUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create([
        'is_active' => true,
        ...$attributes,
    ]);
    $user->assignRole($role);

    return $user;
}

function phase10AttachSearchFile($parent, User $uploader, string $filename): TaskAttachment
{
    return $parent->attachments()->create([
        'uploaded_by' => $uploader->getKey(),
        'path' => 'attachments/'.\Illuminate\Support\Str::uuid().'.pdf',
        'disk' => 'private',
        'original_name' => $filename,
        'mime_type' => 'application/pdf',
        'size' => 1024,
        'uploaded_at' => now(),
    ]);
}

it('does not return another projects tasks or documents to an employee', function (): void {
    $manager = phase10SearchUser('Manager');
    $employee = phase10SearchUser('Employee');

    $visibleProject = Project::factory()->create([
        'manager_id' => $manager->getKey(),
        'name' => 'Needle Visible Project',
    ]);
    $hiddenProject = Project::factory()->create([
        'manager_id' => $manager->getKey(),
        'name' => 'Needle Secret Project',
    ]);
    $visibleProject->members()->attach($employee);

    $visibleTask = Task::factory()->create([
        'project_id' => $visibleProject->getKey(),
        'title' => 'Needle Visible Task',
    ]);
    $hiddenTask = Task::factory()->create([
        'project_id' => $hiddenProject->getKey(),
        'title' => 'Needle Secret Task',
    ]);

    $visibleComment = TaskComment::factory()->create([
        'task_id' => $visibleTask->getKey(),
        'user_id' => $employee->getKey(),
    ]);
    $hiddenComment = TaskComment::factory()->create([
        'task_id' => $hiddenTask->getKey(),
        'user_id' => $manager->getKey(),
    ]);
    $visibleSubmission = TaskSubmission::factory()->create([
        'task_id' => $visibleTask->getKey(),
        'submitted_by' => $employee->getKey(),
    ]);
    $hiddenSubmission = TaskSubmission::factory()->create([
        'task_id' => $hiddenTask->getKey(),
        'submitted_by' => $manager->getKey(),
    ]);

    phase10AttachSearchFile($visibleProject, $manager, 'Needle-visible-project.pdf');
    $visibleAttachment = phase10AttachSearchFile($visibleTask, $employee, 'Needle-visible-report.pdf');
    phase10AttachSearchFile($visibleComment, $employee, 'Needle-visible-comment.pdf');
    phase10AttachSearchFile($visibleSubmission, $employee, 'Needle-visible-submission.pdf');
    phase10AttachSearchFile($hiddenTask, $manager, 'Needle-secret-report.pdf');
    phase10AttachSearchFile($hiddenProject, $manager, 'Needle-secret-project-file.pdf');
    phase10AttachSearchFile($hiddenComment, $manager, 'Needle-secret-comment.pdf');
    phase10AttachSearchFile($hiddenSubmission, $manager, 'Needle-secret-submission.pdf');

    $this->actingAs($employee)
        ->getJson(route('global-search.index', ['q' => 'Needle']))
        ->assertOk()
        ->assertJsonPath('groups.projects.0.title', 'Needle Visible Project')
        ->assertJsonPath('groups.tasks.0.title', 'Needle Visible Task')
        ->assertJsonFragment(['title' => 'Needle-visible-report.pdf'])
        ->assertJsonFragment(['title' => 'Needle-visible-project.pdf'])
        ->assertJsonFragment(['title' => 'Needle-visible-comment.pdf'])
        ->assertJsonFragment(['title' => 'Needle-visible-submission.pdf'])
        ->assertJsonMissing(['title' => 'Needle Secret Project'])
        ->assertJsonMissing(['title' => 'Needle Secret Task'])
        ->assertJsonMissing(['title' => 'Needle-secret-report.pdf'])
        ->assertJsonMissing(['title' => 'Needle-secret-project-file.pdf'])
        ->assertJsonMissing(['title' => 'Needle-secret-comment.pdf'])
        ->assertJsonMissing(['title' => 'Needle-secret-submission.pdf'])
        ->assertJsonPath('groups.users', []);

    expect($visibleAttachment->exists)->toBeTrue();
});

it('allows managers to search readable project and task records but not the user directory', function (): void {
    $manager = phase10SearchUser('Manager');
    $otherManager = phase10SearchUser('Manager');
    $project = Project::factory()->create([
        'manager_id' => $otherManager->getKey(),
        'name' => 'ManagerSearch Project',
    ]);
    $task = Task::factory()->create([
        'project_id' => $project->getKey(),
        'title' => 'ManagerSearch Task',
    ]);
    $target = phase10SearchUser('Employee', ['name' => 'ManagerSearch Employee']);
    $project->members()->attach($target);

    $this->actingAs($manager)
        ->getJson(route('global-search.index', ['q' => 'ManagerSearch']))
        ->assertOk()
        ->assertJsonPath('groups.projects.0.title', 'ManagerSearch Project')
        ->assertJsonPath('groups.tasks.0.title', 'ManagerSearch Task')
        ->assertJsonPath('groups.users', []);

    expect($task->exists)->toBeTrue();
});

it('allows only super admins to search users and still keeps private documents scoped to visible parents', function (): void {
    $admin = phase10SearchUser('Super Admin');
    $manager = phase10SearchUser('Manager');
    $employee = phase10SearchUser('Employee', ['name' => 'DirectoryNeedle Employee']);
    $visibleProject = Project::factory()->create([
        'manager_id' => $manager->getKey(),
        'name' => 'DirectoryNeedle Visible Project',
    ]);
    $hiddenProject = Project::factory()->create([
        'manager_id' => $manager->getKey(),
        'name' => 'DirectoryNeedle Hidden Project',
    ]);
    $visibleProject->members()->attach($employee);
    phase10AttachSearchFile($hiddenProject, $manager, 'DirectoryNeedle-hidden.pdf');

    $this->actingAs($admin)
        ->getJson(route('global-search.index', ['q' => 'DirectoryNeedle']))
        ->assertOk()
        ->assertJsonFragment(['title' => 'DirectoryNeedle Employee'])
        ->assertJsonFragment(['title' => 'DirectoryNeedle Hidden Project'])
        ->assertJsonFragment(['title' => 'DirectoryNeedle-hidden.pdf']);

    $this->actingAs($manager)
        ->getJson(route('global-search.index', ['q' => 'DirectoryNeedle']))
        ->assertOk()
        ->assertJsonPath('groups.users', []);
});

it('requires a meaningful search term and is protected by authentication', function (): void {
    $this->getJson(route('global-search.index', ['q' => 'x']))
        ->assertUnauthorized();

    $admin = phase10SearchUser('Super Admin');

    $this->actingAs($admin)
        ->getJson(route('global-search.index', ['q' => 'x']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('q');
});
