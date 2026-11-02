<?php

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Events\TaskAssigned;
use App\Http\Requests\Tasks\StoreTaskRequest;
use App\Http\Requests\Tasks\UpdateTaskRequest;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\TimeEntry;
use App\Services\TaskStatusService;
use App\Services\TimeEntryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function __construct(
        private readonly TaskStatusService $statusService,
        private readonly TimeEntryService $timeEntryService
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Task::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(array_map(
                fn (TaskStatus $status) => $status->value,
                TaskStatus::cases()
            ))],
            'priority' => ['nullable', Rule::in(array_map(
                fn (TaskPriority $priority) => $priority->value,
                TaskPriority::cases()
            ))],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
        ]);

        $query = Task::query()
            ->whereHas('project')
            ->with(['project', 'creator', 'assignees'])
            ->withCount('comments')
            ->withSum([
                'timeEntries as actual_minutes' => fn ($entries) => $entries
                    ->whereNotNull('ended_at')
                    ->whereNotNull('total_minutes'),
            ], 'total_minutes');

        if (
            auth()->user()->hasRole('Employee')
            && ! auth()->user()->hasAnyRole(['Super Admin', 'Manager', 'Viewer'])
        ) {
            $query->whereHas('project.members', fn ($members) => $members
                ->where('users.id', auth()->id()));
        }

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(fn ($builder) => $builder
                ->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%"));
        }

        foreach (['status', 'priority', 'project_id'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        $tasks = $query->latest()->paginate(12)->withQueryString();

        $projects = $this->visibleProjectsForFilter();
        $statuses = TaskStatus::cases();
        $priorities = TaskPriority::cases();

        return view('tasks.index', compact(
            'tasks',
            'projects',
            'statuses',
            'priorities',
            'filters'
        ));
    }

    public function create(Request $request): View
    {
        $projects = $this->manageableProjects();
        abort_if($projects->isEmpty(), 403, 'You do not manage any projects where tasks can be created.');

        $selectedProjectId = (int) $request->query('project_id', $projects->first()->getKey());
        abort_unless($projects->contains('id', $selectedProjectId), 403);
        $selectedProject = $projects->firstWhere('id', $selectedProjectId);
        Gate::authorize('create', [Task::class, $selectedProject]);

        $task = new Task([
            'project_id' => $selectedProjectId,
            'status' => TaskStatus::Backlog,
            'priority' => TaskPriority::Medium,
        ]);
        $employees = $this->employeesForProjects($projects->modelKeys());

        return view('tasks.create', compact('task', 'projects', 'employees'));
    }

    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $assigneeId = $data['assigned_employee_id'] ?? null;
        unset($data['assigned_employee_id']);

        $task = DB::transaction(function () use ($data, $assigneeId): Task {
            $task = Task::create([
                ...$data,
                'created_by' => auth()->id(),
                'status' => TaskStatus::Backlog,
            ]);

            $this->statusService->recordInitialStatus($task, auth()->user());

            if ($assigneeId) {
                Gate::authorize('assign', $task);
                $task->assignees()->sync([
                    $assigneeId => ['assigned_by' => auth()->id()],
                ]);

                $task = $this->statusService->changeStatus(
                    $task,
                    TaskStatus::Assigned,
                    auth()->user()
                );
            }

            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'task.created',
                'subject_type' => Task::class,
                'subject_id' => $task->getKey(),
                'properties' => [
                    'project_id' => $task->project_id,
                    'title' => $task->title,
                    'assigned_employee_id' => $assigneeId,
                ],
            ]);

            return $task;
        });

        if ($assigneeId) {
            $task->load('project');
            $assignee = User::query()->find($assigneeId);

            if ($assignee) {
                TaskAssigned::dispatch($task, $assignee, $request->user());
            }
        }

        return redirect()
            ->route('tasks.show', $task)
            ->with('success', 'Task created successfully.');
    }

    public function show(Task $task): View
    {
        Gate::authorize('view', $task);

        $task->load([
            'project.manager',
            'creator',
            'assignees',
            'attachments' => fn ($attachments) => $attachments->with('uploader')->latest('uploaded_at')->latest('id'),
            'comments' => fn ($comments) => $comments->with([
                'user',
                'mentions.mentionedUser',
                'attachments.uploader',
            ])->orderBy('created_at'),
            'statusHistory' => fn ($history) => $history
                ->with('changedBy')
                ->orderBy('created_at')
                ->orderBy('id'),
            'submissions' => fn ($submissions) => $submissions
                ->with(['submittedBy', 'approvals.reviewer', 'attachments.uploader'])
                ->orderBy('submitted_at')
                ->orderBy('id'),
        ])->loadSum([
            'timeEntries as actual_minutes' => fn ($entries) => $entries
                ->whereNotNull('ended_at')
                ->whereNotNull('total_minutes'),
        ], 'total_minutes');

        $allowedTransitions = collect($this->statusService->allowedTransitions($task->status))
            ->filter(function (TaskStatus $status) use ($task): bool {
                if ($status === TaskStatus::Assigned && $task->assignees->isEmpty()) {
                    return false;
                }

                return Gate::allows('changeStatus', [$task, $status]);
            })
            ->values();

        $mentionableUsers = $task->project->members()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        if ($task->project->manager && $task->project->manager->is_active) {
            $mentionableUsers->push($task->project->manager);
            $mentionableUsers = $mentionableUsers->unique('id')->sortBy('name')->values();
        }

        $user = auth()->user();
        $canViewProjectTimeEntries = Gate::allows('viewTimeEntries', $task->project);
        $timeEntries = collect();

        if ($canViewProjectTimeEntries) {
            $timeEntries = $task->timeEntries()
                ->with('user')
                ->latest('started_at')
                ->get();
        } elseif ($user->hasRole('Employee') && $user->can('view time entries')) {
            $timeEntries = $task->timeEntries()
                ->where('user_id', $user->getKey())
                ->with('user')
                ->latest('started_at')
                ->get();
        }

        $activeTimer = TimeEntry::query()
            ->where('user_id', $user->getKey())
            ->whereNull('ended_at')
            ->with('task.project')
            ->first();

        return view('tasks.show', [
            'task' => $task,
            'timeEntries' => $timeEntries,
            'activeTimer' => $activeTimer,
            'canTrackTime' => Gate::allows('trackTime', $task),
            'timeSummary' => $this->timeEntryService->varianceForTask($task),
            'allowedTransitions' => $allowedTransitions,
            'canUpdate' => Gate::allows('update', $task),
            'canDelete' => Gate::allows('delete', $task),
            'canComment' => Gate::allows('comment', $task),
            'canSubmit' => Gate::allows('submit', $task),
            'mentionableUsers' => $mentionableUsers,
        ]);
    }

    public function edit(Task $task): View
    {
        Gate::authorize('update', $task);

        $task->load('assignees');
        $projects = collect([$task->project]);
        $employees = $this->employeesForProjects([$task->project_id])
            ->concat($task->assignees)
            ->unique('id')
            ->sortBy('name')
            ->values();

        return view('tasks.edit', compact('task', 'projects', 'employees'));
    }

    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $data = $request->validated();
        $assigneeProvided = array_key_exists('assigned_employee_id', $data);
        $assigneeId = $assigneeProvided
            ? $data['assigned_employee_id']
            : $task->assignees()->first()?->getKey();
        unset($data['assigned_employee_id']);

        $result = DB::transaction(function () use ($task, $data, $assigneeId, $assigneeProvided): array {
            $before = $task->only([
                'title',
                'description',
                'priority',
                'deadline',
                'estimated_hours',
            ]);
            $previousAssigneeIds = $task->assignees()->pluck('users.id')->map(fn ($id) => (int) $id)->all();

            $task->update($data);

            $newAssigneeIds = $assigneeProvided
                ? ($assigneeId ? [(int) $assigneeId] : [])
                : $previousAssigneeIds;
            $assignmentChanged = $previousAssigneeIds !== $newAssigneeIds;
            $newlyAssignedIds = array_values(array_diff($newAssigneeIds, $previousAssigneeIds));

            if ($assigneeProvided && $assignmentChanged) {
                Gate::authorize('assign', $task);
                $task->assignees()->sync($assigneeId ? [
                    $assigneeId => ['assigned_by' => auth()->id()],
                ] : []);
            }

            if ($assignmentChanged) {
                ActivityLog::create([
                    'user_id' => auth()->id(),
                    'action' => 'task.assignee_changed',
                    'subject_type' => Task::class,
                    'subject_id' => $task->getKey(),
                    'properties' => [
                        'before_assignee_ids' => $previousAssigneeIds,
                        'after_assignee_ids' => $newAssigneeIds,
                    ],
                ]);
            }

            // Assigning the first employee advances Backlog to Assigned.
            if (
                $assigneeId
                && $task->status === TaskStatus::Backlog
            ) {
                $this->statusService->changeStatus(
                    $task,
                    TaskStatus::Assigned,
                    auth()->user()
                );
            }

            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'task.updated',
                'subject_type' => Task::class,
                'subject_id' => $task->getKey(),
                'properties' => [
                    'before' => $before,
                    'after' => $task->fresh()->only(array_keys($before)),
                ],
            ]);

            return [
                'task' => $task->fresh(['project']),
                'newly_assigned_ids' => $newlyAssignedIds,
            ];
        });

        foreach ($result['newly_assigned_ids'] as $newAssigneeId) {
            $assignee = User::query()->find($newAssigneeId);
            if ($assignee) {
                TaskAssigned::dispatch($result['task'], $assignee, $request->user());
            }
        }

        return redirect()
            ->route('tasks.show', $task)
            ->with('success', 'Task updated successfully.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        Gate::authorize('delete', $task);

        DB::transaction(function () use ($task): void {
            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'task.archived',
                'subject_type' => Task::class,
                'subject_id' => $task->getKey(),
                'properties' => ['title' => $task->title],
            ]);

            $task->delete();
        });

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Task archived successfully.');
    }

    private function manageableProjects()
    {
        $query = Project::query()->orderBy('name');

        if (! auth()->user()->hasRole('Super Admin')) {
            $query->where('manager_id', auth()->id());
        }

        return $query->get();
    }

    private function visibleProjectsForFilter()
    {
        $query = Project::query()->orderBy('name');

        if (
            auth()->user()->hasRole('Employee')
            && ! auth()->user()->hasAnyRole(['Super Admin', 'Manager', 'Viewer'])
        ) {
            $query->whereHas('members', fn ($members) => $members
                ->where('users.id', auth()->id()));
        }

        return $query->get();
    }

    private function employeesForProjects(array $projectIds)
    {
        return User::query()
            ->role('Employee')
            ->where('is_active', true)
            ->whereHas('projects', fn ($projects) => $projects
                ->whereIn('projects.id', $projectIds))
            ->with(['projects' => fn ($projects) => $projects
                ->whereIn('projects.id', $projectIds)
                ->select('projects.id', 'projects.name')])
            ->orderBy('name')
            ->get();
    }
}
