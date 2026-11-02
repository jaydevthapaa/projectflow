<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Events\ProjectAssigned;
use App\Http\Requests\Projects\StoreProjectRequest;
use App\Http\Requests\Projects\UpdateProjectRequest;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectProgressService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectProgressService $progressService
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Project::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(array_map(
                fn (ProjectStatus $status) => $status->value,
                ProjectStatus::cases()
            ))],
        ]);

        $query = Project::query()
            ->with('manager')
            ->withCount('members')
            ->withCount('tasks')
            ->withCount([
                'tasks as completed_tasks_count' => fn ($tasks) => $tasks
                    ->where('status', TaskStatus::Completed->value),
            ]);

        // Employees only see projects to which they have been added.
        if (
            auth()->user()->hasRole('Employee')
            && ! auth()->user()->hasAnyRole(['Super Admin', 'Manager', 'Viewer'])
        ) {
            $query->whereHas('members', fn ($members) => $members
                ->where('users.id', auth()->id()));
        }

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (
            ! empty($filters['status'])
            && ProjectStatus::tryFrom($filters['status']) !== null
        ) {
            $query->where('status', $filters['status']);
        }

        $projects = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $projects->getCollection()->each(function (Project $project): void {
            $project->setAttribute(
                'progress_percent',
                $this->progressService->calculate($project)
            );
        });

        $statuses = ProjectStatus::cases();

        return view('projects.index', compact('projects', 'statuses', 'filters'));
    }

    public function create(): View
    {
        Gate::authorize('create', Project::class);

        $managers = auth()->user()->hasRole('Super Admin')
            ? $this->activeManagers()
            : collect();
        $employees = $this->activeEmployees();
        $project = new Project([
            'status' => ProjectStatus::Planning,
        ]);

        return view('projects.create', compact(
            'project',
            'managers',
            'employees'
        ));
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $memberIds = $validated['members'] ?? [];
        unset($validated['members']);

        $project = DB::transaction(function () use ($validated, $memberIds) {
            $project = Project::create($validated);
            $project->members()->sync($memberIds);

            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'project.created',
                'subject_type' => Project::class,
                'subject_id' => $project->getKey(),
                'properties' => [
                    'name' => $project->name,
                    'manager_id' => $project->manager_id,
                    'member_ids' => array_values($memberIds),
                ],
                'created_at' => now(),
            ]);

            return $project;
        });

        $project->load('manager');

        if ($project->manager && ! $project->manager->is(auth()->user())) {
            ProjectAssigned::dispatch($project, $project->manager, auth()->user());
        }

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Project created successfully.');
    }

    public function show(Project $project, Request $request): View
    {
        Gate::authorize('view', $project);

        $tab = $request->query('tab', 'overview');
        $allowedTabs = ['overview', 'members', 'tasks', 'files'];
        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'overview';
        }

        $project->load([
            'manager',
            'members' => fn ($members) => $members
                ->with('department')
                ->orderBy('name'),
            'attachments' => fn ($attachments) => $attachments->with('uploader')->latest('uploaded_at')->latest('id'),
        ])->loadCount('tasks')
            ->loadCount([
                'tasks as completed_tasks_count' => fn ($tasks) => $tasks
                    ->where('status', TaskStatus::Completed->value),
            ]);

        $project->setAttribute(
            'progress_percent',
            $this->progressService->calculate($project)
        );

        $tasks = $tab === 'tasks'
            ? $project->tasks()
                ->with(['assignees', 'project'])
                ->latest()
                ->paginate(10, ['*'], 'tasks_page')
                ->withQueryString()
            : collect();

        $canManageMembers = Gate::allows('manageMembers', $project);
        $employees = $canManageMembers ? $this->activeEmployees() : collect();

        return view('projects.show', compact(
            'project',
            'tab',
            'tasks',
            'canManageMembers',
            'employees'
        ));
    }

    public function edit(Project $project): View
    {
        Gate::authorize('update', $project);

        $managers = auth()->user()->hasRole('Super Admin')
            ? $this->activeManagers()
            : collect();
        $employees = $this->activeEmployees();

        return view('projects.edit', compact(
            'project',
            'managers',
            'employees'
        ));
    }

    public function update(
        UpdateProjectRequest $request,
        Project $project
    ): RedirectResponse {
        $validated = $request->validated();

        $previousManagerId = (int) $project->manager_id;

        DB::transaction(function () use ($project, $validated): void {
            $before = $project->only([
                'name',
                'description',
                'manager_id',
                'start_date',
                'end_date',
                'status',
            ]);

            $project->update($validated);

            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'project.updated',
                'subject_type' => Project::class,
                'subject_id' => $project->getKey(),
                'properties' => [
                    'before' => $before,
                    'after' => $project->only(array_keys($before)),
                ],
                'created_at' => now(),
            ]);
        });

        $project->refresh()->load('manager');
        if (
            $project->manager
            && (int) $project->manager_id !== $previousManagerId
            && ! $project->manager->is(auth()->user())
        ) {
            ProjectAssigned::dispatch($project, $project->manager, auth()->user());
        }

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Project updated successfully.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        DB::transaction(function () use ($project): void {
            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'project.archived',
                'subject_type' => Project::class,
                'subject_id' => $project->getKey(),
                'properties' => ['name' => $project->name],
                'created_at' => now(),
            ]);

            // Soft deletion preserves project data and its task relationships.
            $project->delete();
        });

        return redirect()
            ->route('projects.index')
            ->with('success', 'Project archived successfully.');
    }

    private function activeManagers()
    {
        return User::query()
            ->role('Manager')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    private function activeEmployees()
    {
        return User::query()
            ->role('Employee')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }
}
