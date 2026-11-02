<?php

namespace App\QueryFilters;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class TaskFilters
{
    /** Apply policy-aligned visibility before task filters. */
    public function apply(Builder $query, array $filters, User $user): Builder
    {
        $query->visibleTo($user);

        if (filled($filters['search'] ?? null)) {
            $term = trim((string) $filters['search']);
            $prefix = $this->likePrefix($term);
            $contains = $this->likeContains($term);

            $query->where(function (Builder $builder) use ($prefix, $contains): void {
                $builder->where('tasks.title', 'like', $prefix)
                    ->orWhere('tasks.description', 'like', $contains);
            });
        }

        if (filled($filters['project_id'] ?? null)) {
            $query->where('tasks.project_id', (int) $filters['project_id']);
        }

        if (filled($filters['department_id'] ?? null)) {
            $departmentId = (int) $filters['department_id'];
            $query->whereHas('assignees', fn (Builder $assignees) => $assignees
                ->where('users.department_id', $departmentId));
        }

        if (filled($filters['employee_id'] ?? null)) {
            $query->whereHas('assignees', fn (Builder $assignees) => $assignees
                ->where('users.id', (int) $filters['employee_id']));
        }

        foreach (['status', 'priority'] as $field) {
            if (filled($filters[$field] ?? null)) {
                $query->where('tasks.'.$field, $filters[$field]);
            }
        }

        if (filter_var($filters['overdue'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $query->overdue();
        }

        if (filled($filters['deadline'] ?? null)) {
            $query->whereDate('tasks.deadline', $filters['deadline']);
        }

        if (filled($filters['deadline_from'] ?? null)) {
            $query->whereDate('tasks.deadline', '>=', $filters['deadline_from']);
        }

        if (filled($filters['deadline_to'] ?? null)) {
            $query->whereDate('tasks.deadline', '<=', $filters['deadline_to']);
        }

        return $query;
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, User> */
    public function employeeOptions(User $user)
    {
        $visibleProjectIds = Project::query()
            ->visibleTo($user)
            ->select('projects.id');

        return User::query()
            ->role('Employee')
            ->where('is_active', true)
            ->whereHas('assignedTasks', fn (Builder $tasks) => $tasks
                ->whereIn('tasks.project_id', $visibleProjectIds))
            ->orderBy('name')
            ->get(['id', 'name', 'department_id']);
    }

    private function likePrefix(string $term): string
    {
        return addcslashes($term, "\\%_").'%';
    }

    private function likeContains(string $term): string
    {
        return '%'.addcslashes($term, "\\%_").'%';
    }
}
