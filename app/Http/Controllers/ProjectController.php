<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Events\ProjectAssigned;
use App\Http\Requests\Projects\StoreProjectRequest;
use App\Http\Requests\Projects\UpdateProjectRequest;
use App\Models\Project;
use App\Models\Department;
use App\Models\User;
use App\Services\ProjectProgressService;
use App\QueryFilters\ProjectFilters;
use App\Services\ActivityLogger;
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

    public function index(Request $request, ProjectFilters $projectFilters): View
    {
        Gate::authorize('viewAny', Project::class);

        $statusValues = array_map(
            fn (ProjectStatus $status) => $status->value,
            ProjectStatus::cases()
        );

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in($statusValues)],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'employee_id' => ['nullable', 'integer', 'min:1'],
            'start_date_from' => ['nullable', 'date_format:Y-m-d'],
            'start_date_to' => ['nullable', 'date_format:Y-m-d', function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                $from = $request->input('start_date_from');
                if (filled($from) && $value < $from) {
                    $fail('The project start-date end must be on or after the start date.');
                }
            }],
        ]);

        $query = Project::query()
            ->with('manager')
            ->withCount('members')
            ->withCount('tasks')
            ->withCount([
                'tasks as completed_tasks_count' => fn ($tasks) => $tasks
                    ->where('status', TaskStatus::Completed->value),
            ]);

        $projects = $projectFilters
            ->apply($query, $filters, $request->user())
            ->latest('projects.created_at')
            ->paginate(10)
            ->withQueryString();

        $projects->getCollection()->each(function (Project $project): void {
            $project->setAttribute(
                'progress_percent',
                $this->progressService->calculate($project)
            );
        });

        $statuses = ProjectStatus::cases();
        $departments = Department::query()->orderBy('name')->get(['id', 'name']);
        $employees = $projectFilters->employeeOptions($request->user());

        return view('projects.index', compact(
            'projects',
            'statuses',
            'filters',
            'departments',
            'employees'
        ));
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

            if ($memberIds !== []) {
                app(ActivityLogger::class)->record(
                    auth()->user(),
                    'project.members_updated',
                    $project,
                    ['added_user_ids' => array_values(array_map('intval', $memberIds)), 'removed_user_ids' => []],
                    auth()->user()->name.' added '.count($memberIds).' member(s) to '.$project->activityLogLabel().'.'
                );
            }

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
            $project->update($validated);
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
            // The activity observer records the archive without duplicating the event.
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
