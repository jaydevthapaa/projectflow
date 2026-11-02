<?php

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
    Storage::fake('private');
});

function phase6AccessUser(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

function privateTaskAttachment(Task $task, User $uploader): TaskAttachment
{
    $path = 'attachments/tasks/'.$task->id.'/private-test.pdf';
    Storage::disk('private')->put($path, "%PDF-1.4\n%%EOF");

    return $task->attachments()->create([
        'uploaded_by' => $uploader->id,
        'path' => $path,
        'disk' => 'private',
        'original_name' => 'private-test.pdf',
        'mime_type' => 'application/pdf',
        'size' => Storage::disk('private')->size($path),
        'uploaded_at' => now(),
    ]);
}

it('prevents an employee from downloading a file from an inaccessible project', function (): void {
    $employee = phase6AccessUser('Employee');
    $manager = phase6AccessUser('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $task = Task::factory()->create(['project_id' => $project->id]);
    $attachment = privateTaskAttachment($task, $manager);

    $this->actingAs($employee)
        ->get(route('attachments.download', $attachment))
        ->assertForbidden();
});

it('allows a project member to download an attachment from an accessible task', function (): void {
    $employee = phase6AccessUser('Employee');
    $manager = phase6AccessUser('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);
    $task = Task::factory()->create(['project_id' => $project->id]);
    $attachment = privateTaskAttachment($task, $manager);

    $this->actingAs($employee)
        ->get(route('attachments.download', $attachment))
        ->assertOk()
        ->assertHeader('content-disposition');
});

it('allows only the uploader or the owning manager/admin to delete an attachment', function (): void {
    $manager = phase6AccessUser('Manager');
    $otherManager = phase6AccessUser('Manager');
    $employee = phase6AccessUser('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);
    $task = Task::factory()->create(['project_id' => $project->id]);
    $attachment = privateTaskAttachment($task, $employee);

    $this->actingAs($otherManager)
        ->delete(route('attachments.destroy', $attachment))
        ->assertForbidden();

    $this->actingAs($employee)
        ->delete(route('attachments.destroy', $attachment))
        ->assertRedirect();

    expect(TaskAttachment::query()->whereKey($attachment->id)->exists())->toBeFalse();
    Storage::disk('private')->assertMissing($attachment->path);
});

it('allows the project manager and super admin to delete project attachments', function (): void {
    $manager = phase6AccessUser('Manager');
    $admin = phase6AccessUser('Super Admin');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $task = Task::factory()->create(['project_id' => $project->id]);
    $attachment = privateTaskAttachment($task, phase6AccessUser('Employee'));

    $this->actingAs($manager)
        ->delete(route('attachments.destroy', $attachment))
        ->assertRedirect();

    $second = privateTaskAttachment($task, phase6AccessUser('Employee'));

    $this->actingAs($admin)
        ->delete(route('attachments.destroy', $second))
        ->assertRedirect();

    expect(TaskAttachment::query()->whereKey($attachment->id)->exists())->toBeFalse()
        ->and(TaskAttachment::query()->whereKey($second->id)->exists())->toBeFalse();
});


it('applies parent project access to project, comment and submission downloads', function (): void {
    $manager = phase6AccessUser('Manager');
    $member = phase6AccessUser('Employee');
    $outsider = phase6AccessUser('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($member);
    $task = Task::factory()->create(['project_id' => $project->id]);
    $comment = \App\Models\TaskComment::factory()->create([
        'task_id' => $task->id,
        'user_id' => $member->id,
    ]);
    $submission = \App\Models\TaskSubmission::factory()->create([
        'task_id' => $task->id,
        'submitted_by' => $member->id,
    ]);

    $projectPath = 'attachments/projects/'.$project->id.'/project.pdf';
    $commentPath = 'attachments/comments/'.$comment->id.'/comment.pdf';
    $submissionPath = 'attachments/submissions/'.$submission->id.'/submission.pdf';

    foreach ([$projectPath, $commentPath, $submissionPath] as $path) {
        Storage::disk('private')->put($path, "%PDF-1.4\n%%EOF");
    }

    $projectFile = $project->attachments()->create([
        'uploaded_by' => $manager->id, 'path' => $projectPath, 'disk' => 'private',
        'original_name' => 'project.pdf', 'mime_type' => 'application/pdf', 'size' => 12, 'uploaded_at' => now(),
    ]);
    $commentFile = $comment->attachments()->create([
        'uploaded_by' => $member->id, 'path' => $commentPath, 'disk' => 'private',
        'original_name' => 'comment.pdf', 'mime_type' => 'application/pdf', 'size' => 12, 'uploaded_at' => now(),
    ]);
    $submissionFile = $submission->attachments()->create([
        'uploaded_by' => $member->id, 'path' => $submissionPath, 'disk' => 'private',
        'original_name' => 'submission.pdf', 'mime_type' => 'application/pdf', 'size' => 12, 'uploaded_at' => now(),
    ]);

    foreach ([$projectFile, $commentFile, $submissionFile] as $attachment) {
        $this->actingAs($member)
            ->get(route('attachments.download', $attachment))
            ->assertOk();

        $this->actingAs($outsider)
            ->get(route('attachments.download', $attachment))
            ->assertForbidden();
    }
});
