<?php

use App\Enums\ApprovalDecision;
use App\Enums\TaskStatus;
use App\Models\Approval;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Models\TaskStatusHistory;
use App\Models\TaskSubmission;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
    Storage::fake('private');
});

it('covers user creation, task assignment, submission review, private files and workflow notifications end to end', function (): void {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('Super Admin');

    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('Manager');

    // Create the employee through the production user-management endpoint.
    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Critical Journey Employee',
            'email' => 'journey.employee@example.com',
            'password' => 'StrongPassword2026!',
            'password_confirmation' => 'StrongPassword2026!',
            'role' => 'Employee',
            'department_id' => null,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.users.index'));

    $employee = User::query()
        ->where('email', 'journey.employee@example.com')
        ->firstOrFail();

    expect($employee->hasRole('Employee'))->toBeTrue()
        ->and($employee->is_active)->toBeTrue()
        ->and(Hash::check('StrongPassword2026!', $employee->password))->toBeTrue();

    $outsider = User::factory()->create(['is_active' => true]);
    $outsider->assignRole('Employee');

    $project = Project::factory()->create([
        'name' => 'Critical Journey Project',
        'manager_id' => $manager->getKey(),
    ]);
    $project->members()->attach($employee->getKey());

    // Attempt to forge ownership and status. The controller must use the
    // authenticated creator and a server-controlled initial workflow state.
    $this->actingAs($manager)
        ->post(route('tasks.store'), [
            'project_id' => $project->getKey(),
            'title' => 'Complete critical workflow',
            'description' => 'Exercise the normal project delivery lifecycle.',
            'assigned_employee_id' => $employee->getKey(),
            'priority' => 'high',
            'deadline' => now()->addDays(5)->toDateString(),
            'estimated_hours' => 3.5,
            'created_by' => $admin->getKey(),
            'status' => TaskStatus::Completed->value,
            'completed_at' => now()->toDateTimeString(),
        ])
        ->assertSessionHasNoErrors();

    $task = Task::query()->where('title', 'Complete critical workflow')->firstOrFail();

    expect($task->created_by)->toBe($manager->getKey())
        ->and($task->status)->toBe(TaskStatus::Assigned)
        ->and($task->completed_at)->toBeNull()
        ->and($task->assignees()->whereKey($employee->getKey())->exists())->toBeTrue();

    // Only the assigned employee can move the task into active work.
    $this->actingAs($employee)
        ->put(route('tasks.status.update', $task), [
            'status' => TaskStatus::InProgress->value,
        ])
        ->assertRedirect(route('tasks.show', $task));

    // XSS payloads are stored as plain text and must be escaped when rendered.
    $xssPayload = '<script>alert("projectflow-xss")</script>';
    $this->actingAs($employee)
        ->post(route('tasks.comments.store', $task), ['body' => $xssPayload])
        ->assertRedirect(route('tasks.show', $task) . '#comments');

    $comment = TaskComment::query()->where('task_id', $task->getKey())->firstOrFail();
    expect($comment->body)->toBe($xssPayload);

    $this->actingAs($manager)
        ->get(route('tasks.show', $task))
        ->assertOk()
        ->assertDontSee($xssPayload, false)
        ->assertSee(e($xssPayload), false);

    // Upload evidence to the private disk; an unrelated employee must not
    // access the attachment by guessing its identifier.
    $pdf = UploadedFile::fake()->createWithContent(
        'workflow-evidence.pdf',
        "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF"
    );

    $this->actingAs($employee)
        ->post(route('tasks.attachments.store', $task), ['files' => [$pdf]])
        ->assertRedirect();

    $attachment = TaskAttachment::query()->firstOrFail();
    expect($attachment->disk)->toBe('private')
        ->and($attachment->path)->not->toContain('workflow-evidence.pdf');
    Storage::disk('private')->assertExists($attachment->path);

    $this->actingAs($outsider)
        ->get(route('attachments.download', $attachment))
        ->assertForbidden();

    $this->actingAs($employee)
        ->get(route('attachments.download', $attachment))
        ->assertOk();

    // Initial submission -> change request -> employee resumes -> resubmission
    // -> manager approval. The first decision remains in the audit history.
    $this->actingAs($employee)
        ->post(route('tasks.submissions.store', $task), [
            'notes' => 'Initial work is ready for review.',
        ])
        ->assertRedirect(route('tasks.show', $task) . '#review-timeline');

    $firstSubmission = TaskSubmission::query()->where('task_id', $task->getKey())->firstOrFail();
    expect($task->fresh()->status)->toBe(TaskStatus::UnderReview);

    $this->actingAs($manager)
        ->post(route('approvals.request-changes', $firstSubmission), [
            'comment' => 'Please attach the final verification result.',
        ])
        ->assertRedirect(route('approvals.pending'));

    $firstApproval = Approval::query()
        ->where('task_submission_id', $firstSubmission->getKey())
        ->firstOrFail();
    expect($firstApproval->decision)->toBe(ApprovalDecision::ChangesRequested)
        ->and($task->fresh()->status)->toBe(TaskStatus::ChangesRequired);

    $this->actingAs($employee)
        ->put(route('tasks.status.update', $task), [
            'status' => TaskStatus::InProgress->value,
        ])
        ->assertRedirect(route('tasks.show', $task));

    $this->actingAs($employee)
        ->post(route('tasks.submissions.store', $task), [
            'notes' => 'The verification result has now been attached and checked.',
        ])
        ->assertRedirect(route('tasks.show', $task) . '#review-timeline');

    $finalSubmission = TaskSubmission::query()
        ->where('task_id', $task->getKey())
        ->where('id', '<>', $firstSubmission->getKey())
        ->firstOrFail();

    $this->actingAs($manager)
        ->post(route('approvals.approve', $finalSubmission), [
            'comment' => 'The final evidence is complete. Approved.',
        ])
        ->assertRedirect(route('approvals.pending'));

    expect($task->fresh()->status)->toBe(TaskStatus::Completed)
        ->and($task->fresh()->completed_at)->not->toBeNull()
        ->and(TaskSubmission::query()->where('task_id', $task->getKey())->count())->toBe(2)
        ->and(Approval::query()->where('task_submission_id', $firstSubmission->getKey())->value('decision'))
        ->toBe(ApprovalDecision::ChangesRequested)
        ->and(Approval::query()->where('task_submission_id', $finalSubmission->getKey())->value('decision'))
        ->toBe(ApprovalDecision::Approved)
        ->and(TaskStatusHistory::query()->where('task_id', $task->getKey())->count())->toBeGreaterThanOrEqual(6);

    // ShouldQueue listeners and notifications use the test queue's sync driver.
    $managerEvents = $manager->notifications()->get()
        ->map(fn($notification) => $notification->data['event'] ?? null)
        ->all();
    $employeeEvents = $employee->notifications()->get()
        ->map(fn($notification) => $notification->data['event'] ?? null)
        ->all();

    expect($managerEvents)->toContain('task_submitted')
        ->and($employeeEvents)->toContain('task_assigned', 'task_changes_requested', 'task_approved');
});
