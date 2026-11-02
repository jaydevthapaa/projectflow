<?php

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Models\TaskSubmission;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
    Storage::fake('private');
});

function phase6User(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

function phase6Pdf(string $name = 'brief.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent(
        $name,
        "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF"
    );
}

it('uploads project files privately and stores complete metadata', function (): void {
    $manager = phase6User('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);

    $this->actingAs($manager)
        ->post(route('projects.attachments.store', $project), [
            'files' => [phase6Pdf('project-plan.pdf')],
        ])
        ->assertRedirect();

    $attachment = TaskAttachment::query()->firstOrFail();

    expect($attachment->attachable->is($project))->toBeTrue()
        ->and($attachment->uploaded_by)->toBe($manager->id)
        ->and($attachment->original_name)->toBe('project-plan.pdf')
        ->and($attachment->mime_type)->toBe('application/pdf')
        ->and($attachment->size)->toBeGreaterThan(0)
        ->and($attachment->uploaded_at)->not->toBeNull()
        ->and($attachment->disk)->toBe('private')
        ->and($attachment->path)->not->toContain('project-plan.pdf');

    Storage::disk('private')->assertExists($attachment->path);
});

it('supports task, comment and submission attachment parents', function (): void {
    $manager = phase6User('Manager');
    $employee = phase6User('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);
    $task = Task::factory()->create(['project_id' => $project->id]);
    $task->assignees()->attach($employee->id, ['assigned_by' => $manager->id]);
    $comment = TaskComment::factory()->create(['task_id' => $task->id, 'user_id' => $employee->id]);
    $submission = TaskSubmission::factory()->create(['task_id' => $task->id, 'submitted_by' => $employee->id]);

    $this->actingAs($employee)->post(route('tasks.attachments.store', $task), [
        'files' => [phase6Pdf('task.pdf')],
    ])->assertRedirect();

    $this->actingAs($employee)->post(route('comments.attachments.store', $comment), [
        'files' => [phase6Pdf('comment.pdf')],
    ])->assertRedirect();

    $this->actingAs($employee)->post(route('submissions.attachments.store', $submission), [
        'files' => [phase6Pdf('submission.pdf')],
    ])->assertRedirect();

    expect($task->attachments()->count())->toBe(1)
        ->and($comment->attachments()->count())->toBe(1)
        ->and($submission->attachments()->count())->toBe(1);
});

it('rejects files with disallowed extensions', function (): void {
    $manager = phase6User('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);

    $this->actingAs($manager)
        ->from(route('projects.show', $project))
        ->post(route('projects.attachments.store', $project), [
            'files' => [UploadedFile::fake()->create('malware.exe', 10, 'application/x-msdownload')],
        ])
        ->assertSessionHasErrors('files.0');

    expect(TaskAttachment::query()->count())->toBe(0);
});

it('rejects a file larger than ten megabytes', function (): void {
    $manager = phase6User('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);

    $this->actingAs($manager)
        ->from(route('projects.show', $project))
        ->post(route('projects.attachments.store', $project), [
            'files' => [UploadedFile::fake()->create('oversized.pdf', 10241, 'application/pdf')],
        ])
        ->assertSessionHasErrors('files.0');

    expect(TaskAttachment::query()->count())->toBe(0);
});

it('rejects a file whose extension does not match its detected content type', function (): void {
    $manager = phase6User('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);

    $fakePngContent = "\x89PNG\r\n\x1a\n".str_repeat("\0", 32);

    $this->actingAs($manager)
        ->from(route('projects.show', $project))
        ->post(route('projects.attachments.store', $project), [
            'files' => [UploadedFile::fake()->createWithContent('fake.pdf', $fakePngContent)],
        ])
        ->assertSessionHasErrors('files.0');
});

it('does not allow viewers to upload files', function (): void {
    $viewer = phase6User('Viewer');
    $manager = phase6User('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);

    $this->actingAs($viewer)
        ->post(route('projects.attachments.store', $project), [
            'files' => [phase6Pdf()],
        ])
        ->assertForbidden();
});
