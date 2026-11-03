<?php

namespace App\Services\Reports;

use App\Enums\TaskStatus;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aggregate-first report queries. Manager scoping is applied in SQL before
 * pagination/export so reports cannot disclose unrelated project data.
 *
 * Date range semantics:
 * - Task metrics are limited by tasks.created_at.
 * - Logged hours are limited by time_entries.started_at.
 * - Project and department rows remain present with zero task counts where
 *   their parent scope matches the selected filters.
 */
class ReportQueryService
{
    public const REPORTS = ['projects', 'employees', 'departments'];

    public function authorize(User $user): void
    {
        if (! $user->can('view reports') || ! $user->hasAnyRole([
            'Super Admin',
            'Manager',
            'Viewer',
        ])) {
            abort(403);
        }
    }

    public function query(string $report, array $filters, User $user): Builder
    {
        $this->authorize($user);

        return match ($report) {
            'projects' => $this->projectReport($filters, $user),
            'employees' => $this->employeeWorkloadReport($filters, $user),
            'departments' => $this->departmentReport($filters, $user),
            default => throw ValidationException::withMessages([
                'report' => 'The selected report is not available.',
            ]),
        };
    }

    public function filterOptions(User $user): array
    {
        $this->authorize($user);

        $projects = DB::table('projects as p')
            ->whereNull('p.deleted_at')
            ->when($this->isManagerScoped($user), fn(Builder $query) => $query
                ->where('p.manager_id', $user->getKey()))
            ->orderBy('p.name')
            ->get(['p.id', 'p.name']);

        $departments = DB::table('departments as d')
            ->when($this->isManagerScoped($user), function (Builder $query) use ($user): void {
                $query->whereExists(function (Builder $members) use ($user): void {
                    $members->selectRaw('1')
                        ->from('project_members as pm')
                        ->join('projects as p', 'p.id', '=', 'pm.project_id')
                        ->join('users as u', 'u.id', '=', 'pm.user_id')
                        ->whereColumn('u.department_id', 'd.id')
                        ->where('u.is_active', true)
                        ->where('p.manager_id', $user->getKey())
                        ->whereNull('p.deleted_at');
                });
            })
            ->orderBy('d.name')
            ->get(['d.id', 'd.name']);

        return compact('projects', 'departments');
    }

    public function projectReport(array $filters, User $user): Builder
    {
        $taskStats = DB::table('tasks as t')
            ->whereNull('t.deleted_at');
        $this->applyTaskDateRange($taskStats, 't', $filters);
        $this->applyTaskProjectScope($taskStats, 't', $filters, $user);

        $taskStats->select('t.project_id')
            ->selectRaw('COUNT(*) AS total_tasks')
            ->selectRaw(
                'SUM(CASE WHEN t.status = ? THEN 1 ELSE 0 END) AS completed_tasks',
                [TaskStatus::Completed->value]
            )
            ->selectRaw(
                'SUM(CASE WHEN t.status <> ? THEN 1 ELSE 0 END) AS pending_tasks',
                [TaskStatus::Completed->value]
            )
            ->selectRaw(
                'SUM(CASE WHEN t.deadline IS NOT NULL AND t.deadline < ? AND t.status <> ? THEN 1 ELSE 0 END) AS overdue_tasks',
                [today()->toDateString(), TaskStatus::Completed->value]
            )
            ->selectRaw(
                'AVG(CASE WHEN t.completed_at IS NOT NULL THEN ' . $this->completionDurationHoursExpression('t') . ' ELSE NULL END) AS average_completion_hours'
            )
            ->groupBy('t.project_id');

        $query = DB::table('projects as p')
            ->leftJoinSub($taskStats, 'task_stats', fn($join) => $join
                ->on('task_stats.project_id', '=', 'p.id'))
            ->leftJoin('users as manager', 'manager.id', '=', 'p.manager_id')
            ->whereNull('p.deleted_at')
            ->when($this->isManagerScoped($user), fn(Builder $builder) => $builder
                ->where('p.manager_id', $user->getKey()))
            ->when($filters['project_id'] ?? null, fn(Builder $builder, $id) => $builder
                ->where('p.id', $id))
            ->when($filters['department_id'] ?? null, function (Builder $builder, $departmentId) use ($filters): void {
                $builder->where(function (Builder $departmentScope) use ($departmentId, $filters): void {
                    $departmentScope->where('manager.department_id', $departmentId)
                        ->orWhereExists(function (Builder $members) use ($departmentId): void {
                            $members->selectRaw('1')
                                ->from('project_members as pm')
                                ->join('users as member', 'member.id', '=', 'pm.user_id')
                                ->whereColumn('pm.project_id', 'p.id')
                                ->where('member.department_id', $departmentId);
                        })
                        ->orWhereExists(function (Builder $assignees) use ($departmentId, $filters): void {
                            $assignees->selectRaw('1')
                                ->from('tasks as assigned_task')
                                ->join('task_assignees as ta', 'ta.task_id', '=', 'assigned_task.id')
                                ->join('users as assignee', 'assignee.id', '=', 'ta.user_id')
                                ->whereColumn('assigned_task.project_id', 'p.id')
                                ->whereNull('assigned_task.deleted_at')
                                ->where('assignee.department_id', $departmentId);
                            $this->applyTaskDateRange($assignees, 'assigned_task', $filters);
                        });
                });
            })
            ->select([
                'p.id',
                'p.name as project_name',
                'p.status as project_status',
                'p.start_date',
                'p.end_date',
                'manager.name as manager_name',
            ])
            ->selectRaw('COALESCE(task_stats.total_tasks, 0) AS total_tasks')
            ->selectRaw('COALESCE(task_stats.completed_tasks, 0) AS completed_tasks')
            ->selectRaw('COALESCE(task_stats.pending_tasks, 0) AS pending_tasks')
            ->selectRaw('COALESCE(task_stats.overdue_tasks, 0) AS overdue_tasks')
            ->selectRaw('task_stats.average_completion_hours AS average_completion_hours')
            ->orderBy('p.name')
            ->orderBy('p.id');

        return $query;
    }

    public function employeeWorkloadReport(array $filters, User $user): Builder
    {
        $taskStats = DB::table('task_assignees as ta')
            ->join('tasks as t', 't.id', '=', 'ta.task_id')
            ->whereNull('t.deleted_at');
        $this->applyTaskDateRange($taskStats, 't', $filters);
        $this->applyTaskProjectScope($taskStats, 't', $filters, $user);
        $taskStats->select('ta.user_id')
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN t.status <> ? THEN t.id END) AS active_tasks',
                [TaskStatus::Completed->value]
            )
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN t.status = ? THEN t.id END) AS completed_tasks',
                [TaskStatus::Completed->value]
            )
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN t.deadline IS NOT NULL AND t.deadline < ? AND t.status <> ? THEN t.id END) AS overdue_tasks',
                [today()->toDateString(), TaskStatus::Completed->value]
            )
            ->groupBy('ta.user_id');

        $timeStats = DB::table('time_entries as te')
            ->join('tasks as timed_task', 'timed_task.id', '=', 'te.task_id')
            ->whereNotNull('te.ended_at')
            ->whereNotNull('te.total_minutes')
            ->whereNull('timed_task.deleted_at');
        $this->applyTimeDateRange($timeStats, 'te', $filters);
        $this->applyTaskProjectScope($timeStats, 'timed_task', $filters, $user);
        $timeStats->select('te.user_id')
            ->selectRaw('SUM(te.total_minutes) AS total_minutes')
            ->groupBy('te.user_id');

        $query = DB::table('users as u')
            ->leftJoin('departments as d', 'd.id', '=', 'u.department_id')
            ->leftJoinSub($taskStats, 'task_stats', fn($join) => $join
                ->on('task_stats.user_id', '=', 'u.id'))
            ->leftJoinSub($timeStats, 'time_stats', fn($join) => $join
                ->on('time_stats.user_id', '=', 'u.id'))
            ->where('u.is_active', true)
            ->whereExists(function (Builder $roles): void {
                $this->employeeRoleExists($roles, 'u.id');
            })
            ->when($filters['department_id'] ?? null, fn(Builder $builder, $id) => $builder
                ->where('u.department_id', $id))
            ->when($this->isManagerScoped($user) || ($filters['project_id'] ?? null), function (Builder $builder) use ($user, $filters): void {
                $builder->whereExists(function (Builder $members) use ($user, $filters): void {
                    $members->selectRaw('1')
                        ->from('project_members as pm')
                        ->join('projects as member_project', 'member_project.id', '=', 'pm.project_id')
                        ->whereColumn('pm.user_id', 'u.id')
                        ->whereNull('member_project.deleted_at')
                        ->when($this->isManagerScoped($user), fn(Builder $q) => $q
                            ->where('member_project.manager_id', $user->getKey()))
                        ->when($filters['project_id'] ?? null, fn(Builder $q, $id) => $q
                            ->where('member_project.id', $id));
                });
            })
            ->select([
                'u.id',
                'u.name as employee_name',
                'd.name as department_name',
            ])
            ->selectRaw('COALESCE(task_stats.active_tasks, 0) AS active_tasks')
            ->selectRaw('COALESCE(task_stats.completed_tasks, 0) AS completed_tasks')
            ->selectRaw('COALESCE(task_stats.overdue_tasks, 0) AS overdue_tasks')
            ->selectRaw('ROUND(COALESCE(time_stats.total_minutes, 0) / 60.0, 2) AS hours_logged')
            ->orderBy('d.name')
            ->orderBy('u.name')
            ->orderBy('u.id');

        return $query;
    }

    public function departmentReport(array $filters, User $user): Builder
    {
        $employeeStats = DB::table('users as u')
            ->where('u.is_active', true)
            ->whereExists(function (Builder $roles): void {
                $this->employeeRoleExists($roles, 'u.id');
            });
        $employeeStats->when($this->isManagerScoped($user) || ($filters['project_id'] ?? null), function (Builder $builder) use ($user, $filters): void {
            $builder->whereExists(function (Builder $members) use ($user, $filters): void {
                $members->selectRaw('1')
                    ->from('project_members as pm')
                    ->join('projects as p', 'p.id', '=', 'pm.project_id')
                    ->whereColumn('pm.user_id', 'u.id')
                    ->whereNull('p.deleted_at')
                    ->when($this->isManagerScoped($user), fn(Builder $q) => $q
                        ->where('p.manager_id', $user->getKey()))
                    ->when($filters['project_id'] ?? null, fn(Builder $q, $id) => $q
                        ->where('p.id', $id));
            });
        });
        $employeeStats->select('u.department_id')
            ->selectRaw('COUNT(DISTINCT u.id) AS employees_count')
            ->groupBy('u.department_id');

        $projectStats = DB::table('project_members as pm')
            ->join('projects as p', 'p.id', '=', 'pm.project_id')
            ->join('users as member', 'member.id', '=', 'pm.user_id')
            ->where('member.is_active', true)
            ->whereNull('p.deleted_at')
            ->whereExists(function (Builder $roles): void {
                $this->employeeRoleExists($roles, 'member.id');
            })
            ->when($this->isManagerScoped($user), fn(Builder $q) => $q
                ->where('p.manager_id', $user->getKey()))
            ->when($filters['project_id'] ?? null, fn(Builder $q, $id) => $q
                ->where('p.id', $id))
            ->select('member.department_id')
            ->selectRaw('COUNT(DISTINCT p.id) AS projects_count')
            ->groupBy('member.department_id');

        $taskStats = DB::table('tasks as t')
            ->join('task_assignees as ta', 'ta.task_id', '=', 't.id')
            ->join('users as assignee', 'assignee.id', '=', 'ta.user_id')
            ->where('assignee.is_active', true)
            ->whereNull('t.deleted_at')
            ->whereExists(function (Builder $roles): void {
                $this->employeeRoleExists($roles, 'assignee.id');
            });
        $this->applyTaskDateRange($taskStats, 't', $filters);
        $this->applyTaskProjectScope($taskStats, 't', $filters, $user);
        $taskStats->select('assignee.department_id')
            ->selectRaw('COUNT(DISTINCT t.id) AS total_tasks')
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN t.status = ? THEN t.id END) AS completed_tasks',
                [TaskStatus::Completed->value]
            )
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN t.deadline IS NOT NULL AND t.deadline < ? AND t.status <> ? THEN t.id END) AS overdue_tasks',
                [today()->toDateString(), TaskStatus::Completed->value]
            )
            ->groupBy('assignee.department_id');

        $query = DB::table('departments as d')
            ->leftJoinSub($employeeStats, 'employee_stats', fn($join) => $join
                ->on('employee_stats.department_id', '=', 'd.id'))
            ->leftJoinSub($projectStats, 'project_stats', fn($join) => $join
                ->on('project_stats.department_id', '=', 'd.id'))
            ->leftJoinSub($taskStats, 'task_stats', fn($join) => $join
                ->on('task_stats.department_id', '=', 'd.id'))
            ->when($filters['department_id'] ?? null, fn(Builder $builder, $id) => $builder
                ->where('d.id', $id))
            ->when($this->isManagerScoped($user), function (Builder $builder) use ($user, $filters): void {
                $builder->whereExists(function (Builder $scope) use ($user, $filters): void {
                    $scope->selectRaw('1')
                        ->from('project_members as pm')
                        ->join('projects as p', 'p.id', '=', 'pm.project_id')
                        ->join('users as member', 'member.id', '=', 'pm.user_id')
                        ->whereColumn('member.department_id', 'd.id')
                        ->where('p.manager_id', $user->getKey())
                        ->whereNull('p.deleted_at')
                        ->when($filters['project_id'] ?? null, fn(Builder $q, $id) => $q
                            ->where('p.id', $id));
                });
            })
            ->select([
                'd.id',
                'd.name as department_name',
            ])
            ->selectRaw('COALESCE(employee_stats.employees_count, 0) AS employees_count')
            ->selectRaw('COALESCE(project_stats.projects_count, 0) AS projects_count')
            ->selectRaw('COALESCE(task_stats.total_tasks, 0) AS total_tasks')
            ->selectRaw('COALESCE(task_stats.completed_tasks, 0) AS completed_tasks')
            ->selectRaw('COALESCE(task_stats.overdue_tasks, 0) AS overdue_tasks')
            ->selectRaw('CASE WHEN COALESCE(task_stats.total_tasks, 0) = 0 THEN 0 ELSE ROUND(task_stats.completed_tasks * 100.0 / task_stats.total_tasks, 2) END AS completion_rate')
            ->selectRaw('CASE WHEN COALESCE(task_stats.total_tasks, 0) = 0 THEN 0 ELSE ROUND(task_stats.overdue_tasks * 100.0 / task_stats.total_tasks, 2) END AS overdue_rate')
            ->orderBy('d.name')
            ->orderBy('d.id');

        return $query;
    }

    private function applyTaskProjectScope(Builder $query, string $taskAlias, array $filters, User $user): void
    {
        $query->when($filters['project_id'] ?? null, fn(Builder $builder, $id) => $builder
            ->where($taskAlias . '.project_id', $id));

        if ($this->isManagerScoped($user)) {
            $query->whereExists(function (Builder $projects) use ($taskAlias, $user): void {
                $projects->selectRaw('1')
                    ->from('projects as report_project_scope')
                    ->whereColumn('report_project_scope.id', $taskAlias . '.project_id')
                    ->where('report_project_scope.manager_id', $user->getKey())
                    ->whereNull('report_project_scope.deleted_at');
            });
        }
    }

    private function applyTaskDateRange(Builder $query, string $alias, array $filters): void
    {
        $query->when($filters['date_from'] ?? null, fn(Builder $builder, $date) => $builder
            ->where($alias . '.created_at', '>=', $date . ' 00:00:00'))
            ->when($filters['date_to'] ?? null, fn(Builder $builder, $date) => $builder
                ->where($alias . '.created_at', '<', \Illuminate\Support\Carbon::parse($date)->addDay()->toDateString() . ' 00:00:00'));
    }

    private function applyTimeDateRange(Builder $query, string $alias, array $filters): void
    {
        $query->when($filters['date_from'] ?? null, fn(Builder $builder, $date) => $builder
            ->where($alias . '.started_at', '>=', $date . ' 00:00:00'))
            ->when($filters['date_to'] ?? null, fn(Builder $builder, $date) => $builder
                ->where($alias . '.started_at', '<', \Illuminate\Support\Carbon::parse($date)->addDay()->toDateString() . ' 00:00:00'));
    }

    private function employeeRoleExists(Builder $query, string $userIdColumn): void
    {
        $roleAssignments = config('permission.table_names.model_has_roles', 'model_has_roles');
        $rolesTable = config('permission.table_names.roles', 'roles');
        $rolePivotKey = config('permission.column_names.role_pivot_key') ?: 'role_id';
        $modelMorphKey = config('permission.column_names.model_morph_key') ?: 'model_id';

        $query->from($roleAssignments . ' as report_mhr')
            ->join($rolesTable . ' as report_roles', 'report_roles.id', '=', 'report_mhr.' . $rolePivotKey)
            ->whereColumn('report_mhr.' . $modelMorphKey, $userIdColumn)
            ->where('report_mhr.model_type', (new User())->getMorphClass())
            ->where('report_roles.name', 'Employee')
            ->where('report_roles.guard_name', 'web');
    }

    private function isManagerScoped(User $user): bool
    {
        return $user->hasRole('Manager') && ! $user->hasRole('Super Admin');
    }

    private function completionDurationHoursExpression(string $alias): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "((julianday({$alias}.completed_at) - julianday({$alias}.created_at)) * 24)",
            'pgsql' => "(EXTRACT(EPOCH FROM ({$alias}.completed_at - {$alias}.created_at)) / 3600)",
            default => "(TIMESTAMPDIFF(SECOND, {$alias}.created_at, {$alias}.completed_at) / 3600)",
        };
    }
}
