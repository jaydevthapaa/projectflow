<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Department;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\TimeEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DashboardAnalyticsService
{
    public function __construct(
        private readonly ProjectProgressService $progressService,
    ) {
    }

    /**
     * Build a dashboard data set constrained to the signed-in user's role.
     *
     * Managers see projects they manage, Employees see their assigned tasks
     * and member projects, and Viewers see portfolio-level read-only metrics.
     * Unknown or unassigned roles are denied rather than given global data.
     *
     * @return array<string, mixed>
     */
    public function for(User $user): array
    {
        abort_unless($user->is_active, 403, 'Your account is inactive.');
        abort_unless($user->can('view projects') && $user->can('view tasks'), 403);

        $role = $this->resolveRole($user);

        $projectQuery = $this->projectQuery($user, $role);
        $taskQuery = $this->taskQuery($user, $role);

        $projectCount = (clone $projectQuery)->count();
        $activeProjectCount = (clone $projectQuery)
            ->where('status', ProjectStatus::Active->value)
            ->count();

        $taskCount = (clone $taskQuery)->count();
        $completedTaskCount = (clone $taskQuery)
            ->where('status', TaskStatus::Completed->value)
            ->count();
        $inProgressTaskCount = (clone $taskQuery)
            ->where('status', TaskStatus::InProgress->value)
            ->count();
        $underReviewTaskCount = (clone $taskQuery)
            ->where('status', TaskStatus::UnderReview->value)
            ->count();
        $changesRequiredTaskCount = (clone $taskQuery)
            ->where('status', TaskStatus::ChangesRequired->value)
            ->count();
        $overdueTaskCount = (clone $taskQuery)->overdue()->count();

        $pendingApprovalQuery = $this->pendingApprovalQuery($user, $role);
        $pendingApprovalCount = $pendingApprovalQuery->count();

        $weekStart = CarbonImmutable::now(config('app.timezone'))->startOfWeek();
        $weekEnd = CarbonImmutable::now(config('app.timezone'))->endOfWeek();
        // Viewers have reporting/analytics access, but do not have the
        // separate permission to inspect time-entry data.
        $weeklyMinutes = 0;
        if ($user->can('view time entries')) {
            $weeklyMinutes = $this->timeEntryQuery($user, $role)
                ->whereNotNull('ended_at')
                ->whereNotNull('total_minutes')
                ->whereBetween('started_at', [$weekStart, $weekEnd])
                ->sum('total_minutes');
        }

        $projects = (clone $projectQuery)
            ->with('manager:id,name')
            ->withCount('tasks')
            ->withCount([
                'tasks as completed_tasks_count' => fn (Builder $tasks) => $tasks
                    ->where('status', TaskStatus::Completed->value),
            ])
            ->latest('projects.updated_at')
            ->limit(6)
            ->get();

        $projects->each(function (Project $project): void {
            $project->setAttribute(
                'progress_percent',
                $this->progressService->calculate($project),
            );
        });

        $recentTasks = (clone $taskQuery)
            ->with(['project:id,name', 'assignees:id,name'])
            ->latest('tasks.updated_at')
            ->limit(8)
            ->get();

        $pendingApprovals = $pendingApprovalQuery
            ->with([
                'task:id,project_id,title,status',
                'task.project:id,name,manager_id',
                'submittedBy:id,name',
            ])
            ->latest('submitted_at')
            ->limit(5)
            ->get();

        $taskStatusCounts = (clone $taskQuery)
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $taskStatusBreakdown = collect(TaskStatus::cases())
            ->map(fn (TaskStatus $status): array => [
                'value' => $status->value,
                'label' => str($status->value)->replace('_', ' ')->title()->toString(),
                'count' => (int) ($taskStatusCounts[$status->value] ?? 0),
            ]);

        $metrics = [
            'projects_count' => $projectCount,
            'active_projects_count' => $activeProjectCount,
            'tasks_count' => $taskCount,
            'completed_tasks_count' => $completedTaskCount,
            'in_progress_tasks_count' => $inProgressTaskCount,
            'under_review_tasks_count' => $underReviewTaskCount,
            'changes_required_tasks_count' => $changesRequiredTaskCount,
            'overdue_tasks_count' => $overdueTaskCount,
            'pending_approvals_count' => $pendingApprovalCount,
            'weekly_hours' => round(((int) $weeklyMinutes) / 60, 2),
        ];

        if ($role === 'Super Admin') {
            $metrics['users_count'] = User::query()->count();
            $metrics['active_users_count'] = User::query()->where('is_active', true)->count();
            $metrics['departments_count'] = Department::query()->count();
        }

        if ($role === 'Manager') {
            $metrics['team_members_count'] = ProjectMember::query()
                ->whereIn('project_id', (clone $projectQuery)->select('projects.id'))
                ->distinct()
                ->count('user_id');
        }

        if ($role === 'Employee') {
            $metrics['active_timers_count'] = (clone $this->timeEntryQuery($user, $role))
                ->whereNull('ended_at')
                ->count();
        }

        return [
            'dashboardRole' => $role,
            'metrics' => $metrics,
            'projects' => $projects,
            'recentTasks' => $recentTasks,
            'pendingApprovals' => $pendingApprovals,
            'taskStatusBreakdown' => $taskStatusBreakdown,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
        ];
    }

    private function resolveRole(User $user): string
    {
        foreach (['Super Admin', 'Manager', 'Employee', 'Viewer'] as $role) {
            if ($user->hasRole($role)) {
                return $role;
            }
        }

        throw new HttpException(403, 'Your account does not have a supported dashboard role.');
    }

    private function projectQuery(User $user, string $role): Builder
    {
        $query = Project::query();

        return match ($role) {
            'Manager' => $query->where('manager_id', $user->getKey()),
            'Employee' => $query->whereHas('members', fn (Builder $members) => $members
                ->where('users.id', $user->getKey())),
            'Super Admin', 'Viewer' => $query,
            default => $query->whereRaw('1 = 0'),
        };
    }

    private function taskQuery(User $user, string $role): Builder
    {
        $query = Task::query()->whereHas('project');

        return match ($role) {
            'Manager' => $query->whereHas('project', fn (Builder $projects) => $projects
                ->where('manager_id', $user->getKey())),
            'Employee' => $query
                ->whereHas('project.members', fn (Builder $members) => $members
                    ->where('users.id', $user->getKey()))
                ->whereHas('assignees', fn (Builder $assignees) => $assignees
                    ->where('users.id', $user->getKey())),
            'Super Admin', 'Viewer' => $query,
            default => $query->whereRaw('1 = 0'),
        };
    }

    private function pendingApprovalQuery(User $user, string $role): Builder
    {
        $query = TaskSubmission::query()
            ->whereDoesntHave('approvals')
            ->whereHas('task.project');

        return match ($role) {
            'Super Admin' => $query,
            'Manager' => $query->whereHas('task.project', fn (Builder $projects) => $projects
                ->where('manager_id', $user->getKey())),
            'Employee', 'Viewer' => $query->whereRaw('1 = 0'),
            default => $query->whereRaw('1 = 0'),
        };
    }

    private function timeEntryQuery(User $user, string $role): Builder
    {
        $query = TimeEntry::query()->whereHas('task.project');

        return match ($role) {
            'Super Admin', 'Viewer' => $query,
            'Manager' => $query->whereHas('task.project', fn (Builder $projects) => $projects
                ->where('manager_id', $user->getKey())),
            'Employee' => $query->where('user_id', $user->getKey()),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
