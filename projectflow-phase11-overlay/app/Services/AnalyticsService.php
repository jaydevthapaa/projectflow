<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Role-scoped, aggregate-first analytics for ProjectFlow dashboards.
 *
 * The service intentionally returns project/workflow metrics rather than
 * individual employee productivity rankings or surveillance-style scores.
 */
class AnalyticsService
{
    public function adminDashboard(): array
    {
        $tasks = Task::query();
        $metrics = $this->taskMetrics(clone $tasks);
        $projects = $this->projectProgress(Project::query(), 8);
        $departmentWorkload = $this->departmentWorkload(clone $tasks);

        return [
            'cards' => [
                ['title' => 'Total employees', 'value' => $this->employeeCount(), 'description' => 'Employee accounts'],
                ['title' => 'Departments', 'value' => Department::query()->count(), 'description' => 'Organizational groups'],
                ['title' => 'Projects', 'value' => Project::query()->count(), 'description' => 'Non-archived projects'],
                ['title' => 'Active tasks', 'value' => $metrics['active_tasks'], 'description' => 'Tasks not yet completed'],
                ['title' => 'Overdue tasks', 'value' => $metrics['overdue_tasks'], 'description' => 'Past deadline and not completed', 'tone' => 'danger'],
            ],
            'metrics' => $metrics,
            'projects' => $projects,
            'departmentWorkload' => $departmentWorkload,
            'recentActivities' => ActivityLog::query()
                ->with('user:id,name,email')
                ->latest('created_at')
                ->latest('id')
                ->limit(10)
                ->get(),
            'charts' => $this->charts($metrics, $projects, $departmentWorkload),
        ];
    }

    public function managerDashboard(User $manager): array
    {
        $projectsQuery = Project::query()->where('manager_id', $manager->getKey());
        $tasks = $this->managerTasks($manager);
        $metrics = $this->taskMetrics(clone $tasks);
        $projects = $this->projectProgress(clone $projectsQuery, 10);
        $departmentWorkload = $this->departmentWorkload(clone $tasks);
        $teamWorkload = $this->teamWorkload($manager);

        $pendingApprovals = TaskSubmission::query()
            ->whereHas('task', function (Builder $query) use ($manager): void {
                $query->where('status', TaskStatus::UnderReview->value)
                    ->whereHas('project', fn (Builder $projects) => $projects
                        ->where('manager_id', $manager->getKey()));
            })
            ->whereDoesntHave('approvals')
            ->count();

        return [
            'cards' => [
                ['title' => 'My projects', 'value' => $projectsQuery->count(), 'description' => 'Projects you manage'],
                ['title' => 'Open team workload', 'value' => (clone $tasks)->where('status', '!=', TaskStatus::Completed->value)->whereHas('assignees')->count(), 'description' => 'Distinct active tasks assigned across your projects'],
                ['title' => 'Pending approvals', 'value' => $pendingApprovals, 'description' => 'Submissions awaiting your review', 'tone' => 'warning'],
                ['title' => 'Overdue tasks', 'value' => $metrics['overdue_tasks'], 'description' => 'Across your projects', 'tone' => 'danger'],
                ['title' => 'Completion rate', 'value' => $metrics['completion_rate'].'%', 'description' => 'Completed tasks divided by all project tasks'],
            ],
            'metrics' => $metrics,
            'projects' => $projects,
            'departmentWorkload' => $departmentWorkload,
            'teamWorkload' => $teamWorkload,
            'charts' => $this->charts($metrics, $projects, $departmentWorkload),
        ];
    }

    public function employeeDashboard(User $employee): array
    {
        $tasks = $this->employeeTasks($employee);
        $metrics = $this->taskMetrics(clone $tasks);
        $today = today();
        $weekEnd = $today->copy()->addDays(7);

        $todayTasks = (clone $tasks)
            ->whereDate('deadline', $today->toDateString())
            ->where('status', '!=', TaskStatus::Completed->value)
            ->count();

        $upcomingDeadlines = (clone $tasks)
            ->whereBetween('deadline', [$today->copy()->addDay()->toDateString(), $weekEnd->toDateString()])
            ->where('status', '!=', TaskStatus::Completed->value)
            ->count();

        $pendingReviews = TaskSubmission::query()
            ->where('submitted_by', $employee->getKey())
            ->whereHas('task', fn (Builder $query) => $query
                ->where('status', TaskStatus::UnderReview->value))
            ->whereDoesntHave('approvals')
            ->count();

        $weekStart = now()->startOfWeek();
        $weekFinish = now()->endOfWeek();
        $timeLoggedMinutes = TimeEntry::query()
            ->where('user_id', $employee->getKey())
            ->whereNotNull('ended_at')
            ->whereNotNull('total_minutes')
            ->whereBetween('started_at', [$weekStart, $weekFinish])
            ->sum('total_minutes');

        $projectsQuery = Project::query()->whereHas(
            'members',
            fn (Builder $members) => $members->where('users.id', $employee->getKey())
        );
        $projects = $this->projectProgress($projectsQuery, 8);

        $upcomingTasks = (clone $tasks)
            ->with('project:id,name')
            ->whereBetween('deadline', [$today->copy()->addDay()->toDateString(), $weekEnd->toDateString()])
            ->where('status', '!=', TaskStatus::Completed->value)
            ->orderBy('deadline')
            ->limit(8)
            ->get(['id', 'project_id', 'title', 'status', 'priority', 'deadline']);

        return [
            'cards' => [
                ['title' => 'My tasks', 'value' => $metrics['total_tasks'], 'description' => 'Tasks assigned to you'],
                ['title' => 'Due today', 'value' => $todayTasks, 'description' => 'Open tasks due today'],
                ['title' => 'Upcoming deadlines', 'value' => $upcomingDeadlines, 'description' => 'Open tasks due in the next seven days'],
                ['title' => 'Pending reviews', 'value' => $pendingReviews, 'description' => 'Your submissions awaiting review', 'tone' => 'warning'],
                ['title' => 'Completed tasks', 'value' => $metrics['completed_tasks'], 'description' => 'Your assigned tasks completed'],
                ['title' => 'Time logged this week', 'value' => $this->formatHours(((float) $timeLoggedMinutes) / 60), 'description' => 'Finalized time entries'],
            ],
            'metrics' => $metrics,
            'projects' => $projects,
            'upcomingTasks' => $upcomingTasks,
            'charts' => $this->charts($metrics, $projects, []),
        ];
    }

    /** Viewer dashboard deliberately exposes aggregate, read-only information. */
    public function viewerDashboard(): array
    {
        $tasks = Task::query();
        $metrics = $this->taskMetrics(clone $tasks);
        $projects = $this->projectProgress(Project::query(), 12);
        $departmentWorkload = $this->departmentWorkload(clone $tasks);

        return [
            'metrics' => $metrics,
            'projects' => $projects,
            'departmentWorkload' => $departmentWorkload,
            'charts' => $this->charts($metrics, $projects, $departmentWorkload),
        ];
    }

    /**
     * Metrics for a role-scoped task query. All totals are database aggregates;
     * no per-task relationship counting is performed.
     *
     * @return array<string, mixed>
     */
    public function taskMetrics(Builder $tasks): array
    {
        $statusRows = (clone $tasks)
            ->select('status')
            ->selectRaw('COUNT(*) AS aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $statusCounts = [];
        foreach (TaskStatus::cases() as $status) {
            $statusCounts[$status->value] = (int) ($statusRows[$status->value] ?? 0);
        }

        $total = array_sum($statusCounts);
        $completed = $statusCounts[TaskStatus::Completed->value] ?? 0;
        $overdue = (clone $tasks)
            ->whereNotNull('deadline')
            ->whereDate('deadline', '<', today()->toDateString())
            ->where('status', '!=', TaskStatus::Completed->value)
            ->count();

        $estimatedHours = (float) ((clone $tasks)->sum('estimated_hours') ?? 0);
        $taskIds = $this->taskIds($tasks);

        $actualMinutes = (float) DB::table('time_entries')
            ->whereIn('task_id', $taskIds)
            ->whereNotNull('ended_at')
            ->whereNotNull('total_minutes')
            ->sum('total_minutes');
        $actualHours = $actualMinutes / 60;

        $completedQuery = (clone $tasks)
            ->where('status', TaskStatus::Completed->value)
            ->whereNotNull('completed_at');
        $averageCompletionHours = $this->averageHoursBetween(
            $completedQuery,
            'tasks.created_at',
            'tasks.completed_at'
        );

        $averageReviewHours = $this->averageReviewHours($taskIds);

        $reopenedTasks = DB::table('task_status_history')
            ->whereIn('task_id', $taskIds)
            ->where('from_status', TaskStatus::UnderReview->value)
            ->where('to_status', TaskStatus::ChangesRequired->value)
            ->distinct()
            ->count('task_id');

        return [
            'total_tasks' => $total,
            'active_tasks' => $total - $completed,
            'completed_tasks' => $completed,
            'overdue_tasks' => $overdue,
            'completion_rate' => $total > 0 ? round(($completed / $total) * 100, 2) : 0.0,
            'average_completion_hours' => $averageCompletionHours,
            'average_review_hours' => $averageReviewHours,
            'estimated_hours' => round($estimatedHours, 2),
            'actual_hours' => round($actualHours, 2),
            'variance_hours' => round($actualHours - $estimatedHours, 2),
            'reopened_tasks' => (int) $reopenedTasks,
            'status_counts' => $statusCounts,
            'bottleneck_stages' => $this->bottleneckStages($taskIds),
        ];
    }

    /**
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    public function projectProgress(Builder $projects, int $limit = 10)
    {
        return (clone $projects)
            ->select(['projects.id', 'projects.name', 'projects.manager_id', 'projects.status'])
            ->withCount([
                'tasks as total_tasks',
                'tasks as completed_tasks' => fn (Builder $tasks) => $tasks
                    ->where('status', TaskStatus::Completed->value),
            ])
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(function (Project $project): array {
                $total = (int) $project->total_tasks;
                $completed = (int) $project->completed_tasks;

                return [
                    'id' => $project->getKey(),
                    'name' => $project->name,
                    'status' => $project->status instanceof ProjectStatus
                        ? Str::headline($project->status->value)
                        : Str::headline((string) $project->status),
                    'total_tasks' => $total,
                    'completed_tasks' => $completed,
                    'progress' => $total > 0 ? round(($completed / $total) * 100, 1) : 0.0,
                ];
            });
    }

    /**
     * Department workload is a count of distinct open tasks with an assignee
     * in that department. It is not an employee performance ranking.
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    public function departmentWorkload(Builder $tasks)
    {
        return DB::table('task_assignees as assignments')
            ->join('users', 'users.id', '=', 'assignments.user_id')
            ->leftJoin('departments', 'departments.id', '=', 'users.department_id')
            ->join('tasks', 'tasks.id', '=', 'assignments.task_id')
            ->whereIn('tasks.id', $this->taskIds($tasks))
            ->where('users.is_active', true)
            ->whereNull('tasks.deleted_at')
            ->where('tasks.status', '!=', TaskStatus::Completed->value)
            ->selectRaw("COALESCE(departments.name, 'Unassigned') AS department")
            ->selectRaw('COUNT(DISTINCT tasks.id) AS open_tasks')
            ->selectRaw('COUNT(DISTINCT users.id) AS assigned_people')
            ->selectRaw('COUNT(*) AS assignments')
            ->groupBy('departments.id', 'departments.name')
            ->orderByDesc('open_tasks')
            ->get();
    }

    /** @return \Illuminate\Support\Collection<int, object> */
    private function teamWorkload(User $manager)
    {
        $tasks = $this->managerTasks($manager);

        return DB::table('task_assignees as assignments')
            ->join('users', 'users.id', '=', 'assignments.user_id')
            ->leftJoin('departments', 'departments.id', '=', 'users.department_id')
            ->join('tasks', 'tasks.id', '=', 'assignments.task_id')
            ->whereIn('tasks.id', $this->taskIds($tasks))
            ->where('users.is_active', true)
            ->whereNull('tasks.deleted_at')
            ->select('departments.name as department')
            ->selectRaw('COUNT(DISTINCT CASE WHEN tasks.status <> ? THEN tasks.id END) AS open_tasks', [TaskStatus::Completed->value])
            ->selectRaw('COUNT(DISTINCT CASE WHEN tasks.status <> ? AND tasks.deadline < ? THEN tasks.id END) AS overdue_tasks', [TaskStatus::Completed->value, today()->toDateString()])
            ->selectRaw('COUNT(DISTINCT users.id) AS team_members')
            ->groupBy('departments.id', 'departments.name')
            ->orderByDesc('open_tasks')
            ->get();
    }

    private function employeeCount(): int
    {
        return User::query()
            ->whereHas('roles', fn (Builder $roles) => $roles->where('name', 'Employee'))
            ->count();
    }

    private function managerTasks(User $manager): Builder
    {
        return Task::query()->whereHas(
            'project',
            fn (Builder $projects) => $projects->where('manager_id', $manager->getKey())
        );
    }

    private function employeeTasks(User $employee): Builder
    {
        return Task::query()
            ->whereHas('assignees', fn (Builder $assignees) => $assignees
                ->where('users.id', $employee->getKey()))
            ->whereHas('project.members', fn (Builder $members) => $members
                ->where('users.id', $employee->getKey()));
    }

    private function taskIds(Builder $tasks): Builder
    {
        return (clone $tasks)->reorder()->select('tasks.id');
    }

    private function averageHoursBetween(Builder $query, string $start, string $end): float
    {
        $expression = DB::connection()->getDriverName() === 'mysql'
            ? "TIMESTAMPDIFF(SECOND, {$start}, {$end})"
            : "((julianday({$end}) - julianday({$start})) * 86400)";

        $seconds = (clone $query)
            ->whereNotNull($start)
            ->whereNotNull($end)
            ->selectRaw("AVG({$expression}) AS average_seconds")
            ->value('average_seconds');

        return $seconds === null ? 0.0 : round(((float) $seconds) / 3600, 2);
    }

    private function averageReviewHours(Builder $taskIds): float
    {
        $driver = DB::connection()->getDriverName();
        $expression = $driver === 'mysql'
            ? 'TIMESTAMPDIFF(SECOND, task_submissions.submitted_at, approvals.reviewed_at)'
            : '((julianday(approvals.reviewed_at) - julianday(task_submissions.submitted_at)) * 86400)';

        $seconds = DB::table('approvals')
            ->join('task_submissions', 'task_submissions.id', '=', 'approvals.task_submission_id')
            ->whereIn('task_submissions.task_id', $taskIds)
            ->whereNotNull('task_submissions.submitted_at')
            ->whereNotNull('approvals.reviewed_at')
            ->selectRaw("AVG({$expression}) AS average_seconds")
            ->value('average_seconds');

        return $seconds === null ? 0.0 : round(((float) $seconds) / 3600, 2);
    }

    /**
     * Average dwell time per workflow stage. The last/current stage is measured
     * up to the current time; completed stages use their next history timestamp.
     * Requires MySQL 8+ or SQLite with window-function support.
     *
     * @return array<int, array{status:string,label:string,average_hours:float,samples:int}>
     */
    private function bottleneckStages(Builder $taskIds): array
    {
        $intervals = DB::table('task_status_history as history')
            ->join('tasks', 'tasks.id', '=', 'history.task_id')
            ->whereIn('history.task_id', $taskIds)
            ->whereNull('tasks.deleted_at')
            ->selectRaw('history.to_status AS status')
            ->selectRaw('history.created_at AS entered_at')
            ->selectRaw(
                'LEAD(history.created_at) OVER (PARTITION BY history.task_id ORDER BY history.created_at, history.id) AS exited_at'
            );

        $now = now()->format('Y-m-d H:i:s');
        $durationExpression = DB::connection()->getDriverName() === 'mysql'
            ? 'AVG(TIMESTAMPDIFF(SECOND, entered_at, COALESCE(exited_at, ?)))'
            : 'AVG((julianday(COALESCE(exited_at, ?)) - julianday(entered_at)) * 86400)';

        return DB::query()
            ->fromSub($intervals, 'stage_intervals')
            ->where(function ($query): void {
                // A completed task has no meaningful ongoing dwell time after
                // completion; all other current stages are measured to now.
                $query->whereNotNull('exited_at')
                    ->orWhere('status', '!=', TaskStatus::Completed->value);
            })
            ->select('status')
            ->selectRaw("{$durationExpression} AS average_seconds, COUNT(*) AS samples", [$now])
            ->groupBy('status')
            ->orderBy('status')
            ->get()
            ->map(fn (object $row): array => [
                'status' => (string) $row->status,
                'label' => Str::headline((string) $row->status),
                'average_hours' => round(((float) $row->average_seconds) / 3600, 2),
                'samples' => (int) $row->samples,
            ])
            ->all();
    }

    private function charts(array $metrics, $projects, $departmentWorkload): array
    {
        $statusLabels = [];
        $statusValues = [];
        foreach (TaskStatus::cases() as $status) {
            $statusLabels[] = Str::headline($status->value);
            $statusValues[] = (int) ($metrics['status_counts'][$status->value] ?? 0);
        }

        $projectNames = [];
        $projectProgress = [];
        foreach ($projects as $project) {
            $projectNames[] = $project['name'];
            $projectProgress[] = $project['progress'];
        }

        $departmentNames = [];
        $departmentOpenTasks = [];
        foreach ($departmentWorkload as $department) {
            $departmentNames[] = (string) $department->department;
            $departmentOpenTasks[] = (int) $department->open_tasks;
        }

        $bottleneckLabels = array_column($metrics['bottleneck_stages'], 'label');
        $bottleneckHours = array_column($metrics['bottleneck_stages'], 'average_hours');

        return [
            'status' => [
                'type' => 'doughnut',
                'title' => 'Task status distribution',
                'labels' => $statusLabels,
                'values' => $statusValues,
            ],
            'hours' => [
                'type' => 'bar',
                'title' => 'Estimated versus actual hours',
                'labels' => ['Estimated', 'Actual'],
                'values' => [$metrics['estimated_hours'], $metrics['actual_hours']],
                'indexAxis' => 'y',
            ],
            'bottlenecks' => [
                'type' => 'bar',
                'title' => 'Average time in each workflow stage (hours)',
                'labels' => $bottleneckLabels,
                'values' => $bottleneckHours,
            ],
            'projects' => [
                'type' => 'bar',
                'title' => 'Project progress (%)',
                'labels' => $projectNames,
                'values' => $projectProgress,
                'indexAxis' => 'y',
            ],
            'departments' => [
                'type' => 'bar',
                'title' => 'Open tasks by department',
                'labels' => $departmentNames,
                'values' => $departmentOpenTasks,
                'indexAxis' => 'y',
            ],
        ];
    }

    private function formatHours(float $hours): string
    {
        return number_format($hours, 2).' h';
    }
}
