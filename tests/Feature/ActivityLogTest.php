<?php

use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\Department;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Services\TaskActivityFeed;
use App\Models\TaskComment;
use App\Events\UserMentioned;
use App\Services\ApprovalService;
use App\Services\SubmissionService;
use App\Services\TaskStatusService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

function phase9User(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

it('records project creation and before after updates through the observer', function (): void {
    $admin = phase9User('Super Admin');
    $manager = phase9User('Manager');

    $this->actingAs($admin);
    $project = Project::factory()->create(['manager_id' => $manager->id, 'name' => 'Initial project']);

    $created = ActivityLog::query()
        ->where('action', 'project.created')
        ->where('subject_type', $project->getMorphClass())
        ->where('subject_id', $project->id)
        ->firstOrFail();

    expect($created->user_id)->toBe($admin->id)
        ->and($created->properties['after']['name'])->toBe('Initial project')
        ->and($created->properties['actor_name'])->toBe($admin->name)
        ->and($created->properties['manager_name'])->toBe($manager->name)
        ->and($created->description)->toContain('assigned it to '.$manager->name);

    $project->update(['name' => 'Updated project']);

    $updated = ActivityLog::query()
        ->where('action', 'project.updated')
        ->where('subject_id', $project->id)
        ->firstOrFail();

    expect($updated->properties['before']['name'])->toBe('Initial project')
        ->and($updated->properties['after']['name'])->toBe('Updated project');
});

it('does not record passwords or remember tokens in user audit changes', function (): void {
    $admin = phase9User('Super Admin');
    $this->actingAs($admin);

    $user = User::factory()->create([
        'name' => 'Audit Subject',
        'email' => 'audit-subject@example.com',
    ]);
    $user->update(['name' => 'Updated Audit Subject']);

    $log = ActivityLog::query()
        ->where('action', 'user.updated')
        ->where('subject_id', $user->id)
        ->latest('id')
        ->firstOrFail();

    expect($log->properties['before'])->toHaveKey('name')
        ->and($log->properties['after']['name'])->toBe('Updated Audit Subject')
        ->and($log->properties['before'])->not->toHaveKey('password')
        ->and($log->properties['after'])->not->toHaveKey('password')
        ->and($log->properties['after'])->not->toHaveKey('remember_token');
});

it('records department creation, changes and deletion', function (): void {
    $admin = phase9User('Super Admin');
    $this->actingAs($admin);

    $department = Department::query()->create(['name' => 'Operations', 'description' => 'Initial']);
    $department->update(['description' => 'Updated']);
    $department->delete();

    expect(ActivityLog::query()->where('subject_type', $department->getMorphClass())
        ->where('subject_id', $department->id)
        ->whereIn('action', ['department.created', 'department.updated', 'department.deleted'])
        ->count())->toBe(3);
});

it('records task creation and changes but relies on TaskStatusService for status transitions', function (): void {
    $admin = phase9User('Super Admin');
    $manager = phase9User('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $this->actingAs($admin);

    $task = Task::factory()->create(['project_id' => $project->id, 'title' => 'Audit task']);
    $task->update(['title' => 'Renamed audit task']);
    $assignee = phase9User('Employee');
    $task->assignees()->attach($assignee->id, ['assigned_by' => $admin->id]);

    app(TaskStatusService::class)->recordInitialStatus($task, $admin);
    app(TaskStatusService::class)->changeStatus($task->fresh(), TaskStatus::Assigned, $admin);

    expect(ActivityLog::query()->where('action', 'task.created')->where('subject_id', $task->id)->count())->toBe(1)
        ->and(ActivityLog::query()->where('action', 'task.updated')->where('subject_id', $task->id)->count())->toBe(1)
        ->and(ActivityLog::query()->where('action', 'task.status_changed')->where('subject_id', $task->id)->count())->toBe(1);
});

it('records readable project manager changes with before and after values', function (): void {
    $admin = phase9User('Super Admin');
    $firstManager = phase9User('Manager');
    $secondManager = phase9User('Manager');
    $this->actingAs($admin);

    $project = Project::factory()->create(['manager_id' => $firstManager->id]);
    $project->update(['manager_id' => $secondManager->id]);

    $log = ActivityLog::query()
        ->where('action', 'project.manager_changed')
        ->where('subject_id', $project->id)
        ->latest('id')
        ->firstOrFail();

    expect($log->properties['before']['manager_id'])->toBe($firstManager->id)
        ->and($log->properties['after']['manager_id'])->toBe($secondManager->id)
        ->and($log->description)->toContain($firstManager->name)
        ->and($log->description)->toContain($secondManager->name);
});

it('records submissions and comments as their own audit entities and includes them in the task feed', function (): void {
    $manager = phase9User('Manager');
    $employee = phase9User('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee->id);
    $task = Task::factory()->inProgress()->create(['project_id' => $project->id]);
    $task->assignees()->attach($employee->id, ['assigned_by' => $manager->id]);

    $this->actingAs($employee);
    $submission = app(SubmissionService::class)->submit(
        $task,
        $employee,
        'Implementation and tests are ready for review.'
    );

    $submissionLog = ActivityLog::query()
        ->where('action', 'task.submitted_for_review')
        ->where('subject_type', $submission->getMorphClass())
        ->where('subject_id', $submission->id)
        ->firstOrFail();

    $this->post(route('tasks.comments.store', $task), [
        'body' => 'Please review the latest implementation.',
    ])->assertRedirect(route('tasks.show', $task).'#comments');

    $comment = TaskComment::query()->where('task_id', $task->id)->latest('id')->firstOrFail();
    $commentLog = ActivityLog::query()
        ->where('action', 'task.comment_added')
        ->where('subject_type', $comment->getMorphClass())
        ->where('subject_id', $comment->id)
        ->firstOrFail();

    $feedActions = app(TaskActivityFeed::class)->forTask($task->fresh())->pluck('action');

    expect($submissionLog->user_id)->toBe($employee->id)
        ->and($submissionLog->properties['task_id'])->toBe($task->id)
        ->and($commentLog->user_id)->toBe($employee->id)
        ->and($commentLog->properties['task_id'])->toBe($task->id)
        ->and($feedActions)->toContain('task.submitted_for_review', 'task.comment_added');
});

it('records task assignment with the actor and assigned employee names', function (): void {
    $manager = phase9User('Manager');
    $employee = phase9User('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee->id);

    $this->actingAs($manager)
        ->post(route('tasks.store'), [
            'project_id' => $project->id,
            'title' => 'Audit assignment task',
            'description' => 'Verify assignment auditing.',
            'assigned_employee_id' => $employee->id,
            'priority' => 'medium',
            'deadline' => null,
            'estimated_hours' => 2,
        ])
        ->assertRedirect();

    $task = Task::query()->where('title', 'Audit assignment task')->firstOrFail();
    $log = ActivityLog::query()
        ->where('action', 'task.assignee_changed')
        ->where('subject_id', $task->id)
        ->firstOrFail();

    expect($log->user_id)->toBe($manager->id)
        ->and($log->properties['before_assignee_ids'])->toBe([])
        ->and($log->properties['after_assignee_ids'])->toBe([$employee->id])
        ->and($log->description)->toContain($manager->name)
        ->and($log->description)->toContain($employee->name);
});

it('records approval decisions as approval entities with reviewer and comments', function (): void {
    $manager = phase9User('Manager');
    $employee = phase9User('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);
    $task = Task::factory()->underReview()->create(['project_id' => $project->id]);
    $task->assignees()->attach($employee->id, ['assigned_by' => $manager->id]);
    $submission = TaskSubmission::query()->create([
        'task_id' => $task->id,
        'submitted_by' => $employee->id,
        'notes' => 'Ready for review',
        'submitted_at' => now(),
    ]);

    $this->actingAs($manager);
    $approval = app(ApprovalService::class)->requestChanges($submission, $manager, 'Please add test evidence.');

    $log = ActivityLog::query()->where('action', 'approval.changes_requested')
        ->where('subject_type', $approval->getMorphClass())
        ->where('subject_id', $approval->id)
        ->firstOrFail();

    expect($log->user_id)->toBe($manager->id)
        ->and($log->properties['comment'])->toBe('Please add test evidence.')
        ->and($log->properties['task_id'])->toBe($task->id);
});

it('records attachment upload and deletion events', function (): void {
    Storage::fake('private');
    $admin = phase9User('Super Admin');
    $manager = phase9User('Manager');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $this->actingAs($admin);

    $attachment = $project->attachments()->create([
        'uploaded_by' => $admin->id,
        'path' => 'attachments/projects/'.$project->id.'/private-file.pdf',
        'disk' => 'private',
        'original_name' => 'brief.pdf',
        'mime_type' => 'application/pdf',
        'size' => 2048,
        'uploaded_at' => now(),
    ]);
    $attachment->delete();

    expect(ActivityLog::query()->where('action', 'attachment.uploaded')->where('subject_id', $attachment->id)->exists())->toBeTrue()
        ->and(ActivityLog::query()->where('action', 'attachment.deleted')->where('subject_id', $attachment->id)->exists())->toBeTrue();
});

it('records successful login events', function (): void {
    $user = phase9User('Super Admin');

    event(new Login('web', $user, false));

    $log = ActivityLog::query()->where('action', 'auth.login')
        ->where('subject_type', $user->getMorphClass())
        ->where('subject_id', $user->id)
        ->firstOrFail();

    expect($log->user_id)->toBe($user->id)
        ->and($log->properties['guard'])->toBe('web')
        ->and($log->description)->toContain('logged in');
});

it('restricts the admin activity log page to super admins and supports filters', function (): void {
    $admin = phase9User('Super Admin');
    $manager = phase9User('Manager');
    $task = Task::factory()->create();

    ActivityLog::query()->create([
        'user_id' => $admin->id,
        'action' => 'task.created',
        'subject_type' => Task::class,
        'subject_id' => $task->id,
        'properties' => ['description' => 'Admin created task.'],
        'created_at' => now(),
    ]);

    $this->actingAs($manager)->get(route('admin.activity-logs.index'))->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.activity-logs.index', [
            'user_id' => $admin->id,
            'entity_type' => 'task',
            'action' => 'task.created',
            'from_date' => today()->toDateString(),
            'to_date' => today()->toDateString(),
        ]))
        ->assertOk()
        ->assertSee('Admin created task.')
        ->assertDontSee('Delete')
        ->assertDontSee('Edit');
});

it('shows related approval and attachment audit events in the task activity feed', function (): void {
    $admin = phase9User('Super Admin');
    $manager = phase9User('Manager');
    $employee = phase9User('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $task = Task::factory()->underReview()->create(['project_id' => $project->id]);
    $task->assignees()->attach($employee->id, ['assigned_by' => $manager->id]);
    $submission = TaskSubmission::query()->create([
        'task_id' => $task->id,
        'submitted_by' => $employee->id,
        'notes' => 'Please review.',
        'submitted_at' => now(),
    ]);

    $this->actingAs($manager);
    app(ApprovalService::class)->approve($submission, $manager, 'Looks good.');

    $this->actingAs($admin)
        ->get(route('tasks.show', $task))
        ->assertOk()
        ->assertSee('Task activity')
        ->assertSee('approved');
});

it('includes user mention events in the related task activity feed', function (): void {
    $manager = phase9User('Manager');
    $employee = phase9User('Employee');
    $mentioned = phase9User('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach([$employee->id, $mentioned->id]);
    $task = Task::factory()->create(['project_id' => $project->id]);
    $comment = TaskComment::query()->create([
        'task_id' => $task->id,
        'user_id' => $employee->id,
        'body' => 'Please review this, @mentioned@example.com',
    ]);

    event(new UserMentioned($comment->load('task'), $mentioned, $employee));

    $feed = app(TaskActivityFeed::class)->forTask($task);

    expect($feed->pluck('action'))->toContain('user.mentioned')
        ->and($feed->firstWhere('action', 'user.mentioned')->description)
        ->toContain($mentioned->name);
});

it('keeps activity logs append-only', function (): void {
    $activity = ActivityLog::factory()->create();

    expect(fn () => $activity->update(['action' => 'changed']))
        ->toThrow(LogicException::class);
    expect(fn () => $activity->delete())->toThrow(LogicException::class);
});
