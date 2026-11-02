<?php

use App\Enums\TaskStatus;
use App\Events\ProjectAssigned;
use App\Events\TaskApproved;
use App\Events\TaskAssigned;
use App\Events\TaskChangesRequested;
use App\Events\TaskCommentAdded;
use App\Events\TaskSubmitted;
use App\Events\UserMentioned;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Notifications\ProjectFlowNotification;
use App\Services\ApprovalService;
use App\Services\SubmissionService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

function phase8User(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

function phase8TaskScenario(TaskStatus $status = TaskStatus::InProgress): array
{
    $manager = phase8User('Manager');
    $employee = phase8User('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);
    $task = Task::factory()->create([
        'project_id' => $project->id,
        'status' => $status,
    ]);
    $task->assignees()->attach($employee->id, ['assigned_by' => $manager->id]);

    return compact('manager', 'employee', 'project', 'task');
}

it('dispatches TaskAssigned when a manager assigns an employee during task creation', function (): void {
    Event::fake([TaskAssigned::class]);

    $manager = phase8User('Manager');
    $employee = phase8User('Employee');
    $project = Project::factory()->create(['manager_id' => $manager->id]);
    $project->members()->attach($employee);

    $this->actingAs($manager)->post(route('tasks.store'), [
        'project_id' => $project->id,
        'title' => 'Notify assigned employee',
        'priority' => 'medium',
        'assigned_employee_id' => $employee->id,
    ])->assertRedirect();

    Event::assertDispatched(TaskAssigned::class, fn (TaskAssigned $event): bool =>
        $event->assignee->is($employee)
        && $event->assignedBy->is($manager)
        && $event->task->title === 'Notify assigned employee'
    );
});

it('dispatches ProjectAssigned when an admin assigns a project to another manager', function (): void {
    Event::fake([ProjectAssigned::class]);

    $admin = phase8User('Super Admin');
    $manager = phase8User('Manager');

    $this->actingAs($admin)->post(route('projects.store'), [
        'name' => 'Assigned project event',
        'description' => 'A project created for a manager.',
        'manager_id' => $manager->id,
        'start_date' => today()->toDateString(),
        'end_date' => today()->addDays(10)->toDateString(),
        'status' => 'planning',
        'members' => [],
    ])->assertRedirect();

    Event::assertDispatched(ProjectAssigned::class, fn (ProjectAssigned $event): bool =>
        $event->manager->is($manager) && $event->assignedBy->is($admin)
    );
});

it('dispatches TaskSubmitted after a submission is committed', function (): void {
    Event::fake([TaskSubmitted::class]);
    ['employee' => $employee, 'task' => $task] = phase8TaskScenario();

    app(SubmissionService::class)->submit($task, $employee, 'Initial implementation is ready.');

    Event::assertDispatched(TaskSubmitted::class, fn (TaskSubmitted $event): bool =>
        $event->submission->task_id === $task->id
        && $event->submission->submitted_by === $employee->id
    );
});

it('dispatches TaskApproved after an approval is committed', function (): void {
    Event::fake([TaskApproved::class]);
    ['manager' => $manager, 'task' => $task, 'employee' => $employee] = phase8TaskScenario(TaskStatus::UnderReview);
    $submission = TaskSubmission::query()->create([
        'task_id' => $task->id,
        'submitted_by' => $employee->id,
        'notes' => 'Ready for approval.',
        'submitted_at' => now(),
    ]);

    app(ApprovalService::class)->approve($submission, $manager, 'Approved.');

    Event::assertDispatched(TaskApproved::class, fn (TaskApproved $event): bool =>
        $event->approval->task_submission_id === $submission->id
    );
});

it('dispatches TaskChangesRequested after a changes decision is committed', function (): void {
    Event::fake([TaskChangesRequested::class]);
    ['manager' => $manager, 'task' => $task, 'employee' => $employee] = phase8TaskScenario(TaskStatus::UnderReview);
    $submission = TaskSubmission::query()->create([
        'task_id' => $task->id,
        'submitted_by' => $employee->id,
        'notes' => 'Please review.',
        'submitted_at' => now(),
    ]);

    app(ApprovalService::class)->requestChanges($submission, $manager, 'Please correct the test cases.');

    Event::assertDispatched(TaskChangesRequested::class, fn (TaskChangesRequested $event): bool =>
        $event->approval->task_submission_id === $submission->id
    );
});

it('dispatches comment and mention events after saving the comment', function (): void {
    Event::fake([TaskCommentAdded::class, UserMentioned::class]);
    ['manager' => $manager, 'employee' => $employee, 'task' => $task] = phase8TaskScenario();

    $this->actingAs($manager)->post(route('tasks.comments.store', $task), [
        'body' => 'Please check this, @'.$employee->email,
    ])->assertRedirect();

    Event::assertDispatched(TaskCommentAdded::class, fn (TaskCommentAdded $event): bool =>
        $event->comment->task_id === $task->id
        && in_array($employee->id, $event->mentionedUserIds, true)
    );
    Event::assertDispatched(UserMentioned::class, fn (UserMentioned $event): bool =>
        $event->mentionedUser->is($employee)
        && $event->mentionedBy->is($manager)
    );
});

it('sends queued workflow notifications to the intended recipients', function (): void {
    Notification::fake();
    ['manager' => $manager, 'employee' => $employee, 'project' => $project, 'task' => $task] = phase8TaskScenario();

    app(\App\Listeners\NotifyTaskAssigned::class)->handle(
        new TaskAssigned($task->load('project'), $employee, $manager)
    );

    Notification::assertSentTo($employee, ProjectFlowNotification::class, fn (ProjectFlowNotification $notification): bool =>
        $notification->eventKey === 'task_assigned'
        && $notification->via($employee) === ['database', 'mail']
    );

    $submission = TaskSubmission::query()->create([
        'task_id' => $task->id,
        'submitted_by' => $employee->id,
        'notes' => 'Please review.',
        'submitted_at' => now(),
    ]);

    app(\App\Listeners\NotifyTaskSubmitted::class)->handle(
        new TaskSubmitted($submission->load(['submittedBy', 'task.project.manager']))
    );

    Notification::assertSentTo($manager, ProjectFlowNotification::class, fn (ProjectFlowNotification $notification): bool =>
        $notification->eventKey === 'task_submitted'
    );

    expect($project->manager_id)->toBe($manager->id);
});

it('registers queued listeners for every requested domain event', function (): void {
    Event::fake();

    Event::assertListening(TaskAssigned::class, \App\Listeners\NotifyTaskAssigned::class);
    Event::assertListening(TaskSubmitted::class, \App\Listeners\NotifyTaskSubmitted::class);
    Event::assertListening(TaskApproved::class, \App\Listeners\NotifyTaskApproved::class);
    Event::assertListening(TaskChangesRequested::class, \App\Listeners\NotifyTaskChangesRequested::class);
    Event::assertListening(TaskCommentAdded::class, \App\Listeners\NotifyTaskCommentAdded::class);
    Event::assertListening(UserMentioned::class, \App\Listeners\NotifyUserMentioned::class);
    Event::assertListening(ProjectAssigned::class, \App\Listeners\NotifyProjectAssigned::class);
});

it('stores notifications as queued database and mail notifications', function (): void {
    $notification = new ProjectFlowNotification(
        'task_assigned',
        'Task assigned',
        'A task was assigned.',
        route('dashboard'),
        ['task_id' => 42]
    );

    expect($notification)->toBeInstanceOf(\Illuminate\Contracts\Queue\ShouldQueue::class)
        ->and($notification->via(new stdClass()))->toBe(['database', 'mail'])
        ->and($notification->toArray(new stdClass()))->toMatchArray([
            'event' => 'task_assigned',
            'title' => 'Task assigned',
            'task_id' => 42,
        ]);
});

it('notifies a mentioned user separately and sends task comment notifications to other participants', function (): void {
    Notification::fake();
    ['manager' => $manager, 'employee' => $employee, 'task' => $task] = phase8TaskScenario();
    $comment = $task->comments()->create([
        'user_id' => $employee->id,
        'body' => 'Work is ready.',
    ]);

    app(\App\Listeners\NotifyTaskCommentAdded::class)->handle(
        new TaskCommentAdded($comment->load(['user', 'task.project.manager', 'task.assignees']))
    );
    Notification::assertSentTo($manager, ProjectFlowNotification::class, fn (ProjectFlowNotification $notification): bool =>
        $notification->eventKey === 'task_comment_added'
    );
    Notification::assertNotSentTo($employee, ProjectFlowNotification::class);

    $mentionComment = $task->comments()->create([
        'user_id' => $manager->id,
        'body' => 'Please check this.',
    ]);
    app(\App\Listeners\NotifyUserMentioned::class)->handle(
        new UserMentioned($mentionComment->load('task.project'), $employee, $manager)
    );
    Notification::assertSentTo($employee, ProjectFlowNotification::class, fn (ProjectFlowNotification $notification): bool =>
        $notification->eventKey === 'user_mentioned'
    );
});

it('notifies the task submitter about approval and requested changes', function (): void {
    Notification::fake();
    ['manager' => $manager, 'employee' => $employee, 'task' => $task] = phase8TaskScenario(TaskStatus::UnderReview);

    $submission = TaskSubmission::query()->create([
        'task_id' => $task->id,
        'submitted_by' => $employee->id,
        'notes' => 'Please review.',
        'submitted_at' => now(),
    ]);
    $approval = $submission->approvals()->create([
        'reviewer_id' => $manager->id,
        'decision' => 'approved',
        'comment' => 'Looks good.',
        'reviewed_at' => now(),
    ]);

    app(\App\Listeners\NotifyTaskApproved::class)->handle(
        new TaskApproved($approval->load('taskSubmission.submittedBy', 'taskSubmission.task'))
    );
    Notification::assertSentTo($employee, ProjectFlowNotification::class, fn (ProjectFlowNotification $notification): bool =>
        $notification->eventKey === 'task_approved'
    );

    $otherSubmission = TaskSubmission::query()->create([
        'task_id' => Task::factory()->underReview()->create(['project_id' => $task->project_id])->id,
        'submitted_by' => $employee->id,
        'notes' => 'Second submission.',
        'submitted_at' => now(),
    ]);
    $changesApproval = $otherSubmission->approvals()->create([
        'reviewer_id' => $manager->id,
        'decision' => 'changes_requested',
        'comment' => 'Please update the screenshots.',
        'reviewed_at' => now(),
    ]);

    app(\App\Listeners\NotifyTaskChangesRequested::class)->handle(
        new TaskChangesRequested($changesApproval->load('taskSubmission.submittedBy', 'taskSubmission.task'))
    );
    Notification::assertSentTo($employee, ProjectFlowNotification::class, fn (ProjectFlowNotification $notification): bool =>
        $notification->eventKey === 'task_changes_requested'
    );
});

it('notifies a newly assigned project manager', function (): void {
    Notification::fake();
    $admin = phase8User('Super Admin');
    $manager = phase8User('Manager');
    $project = Project::factory()->managedBy($manager)->create();

    app(\App\Listeners\NotifyProjectAssigned::class)->handle(
        new ProjectAssigned($project, $manager, $admin)
    );

    Notification::assertSentTo($manager, ProjectFlowNotification::class, fn (ProjectFlowNotification $notification): bool =>
        $notification->eventKey === 'project_assigned'
    );
});

it('does not notify an inactive user or notify a user about their own assignment', function (): void {
    Notification::fake();
    $manager = phase8User('Manager');
    $inactive = User::factory()->create(['is_active' => false]);
    $task = Task::factory()->create();
    $task->load('project');

    app(\App\Listeners\NotifyTaskAssigned::class)->handle(
        new TaskAssigned($task, $inactive, $manager)
    );
    app(\App\Listeners\NotifyTaskAssigned::class)->handle(
        new TaskAssigned($task, $manager, $manager)
    );

    Notification::assertNothingSent();
});

it('notifies deadline recipients through the queued notification channel', function (): void {
    Notification::fake();
    ['manager' => $manager, 'employee' => $employee, 'task' => $task] = phase8TaskScenario();

    app(\App\Listeners\NotifyTaskDeadlineApproaching::class)->handle(
        new \App\Events\TaskDeadlineApproaching($task, $employee, today()->toDateString())
    );
    app(\App\Listeners\NotifyTaskOverdue::class)->handle(
        new \App\Events\TaskOverdue($task, $manager, today()->subDay()->toDateString())
    );

    Notification::assertSentTo($employee, ProjectFlowNotification::class, fn (ProjectFlowNotification $notification): bool =>
        $notification->eventKey === 'task_deadline_approaching'
    );
    Notification::assertSentTo($manager, ProjectFlowNotification::class, fn (ProjectFlowNotification $notification): bool =>
        $notification->eventKey === 'task_overdue'
    );
});
