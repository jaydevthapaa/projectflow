<?php

namespace App\QueryFilters;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ProjectFilters
{
    /**
     * Apply policy-aligned visibility first, then user-selected filters.
     * Department means the department of the project's manager or any member.
     * Employee means a project member.
     */
    public function apply(Builder $query, array $filters, User $user): Builder
    {
        $query->visibleTo($user);

        if (filled($filters['search'] ?? null)) {
            $term = trim((string) $filters['search']);
            $prefix = $this->likePrefix($term);
            $contains = $this->likeContains($term);

            $query->where(function (Builder $builder) use ($prefix, $contains): void {
                $builder->where('projects.name', 'like', $prefix)
                    ->orWhere('projects.description', 'like', $contains);
            });
        }

        if (filled($filters['status'] ?? null)) {
            $query->where('projects.status', $filters['status']);
        }

        if (filled($filters['department_id'] ?? null)) {
            $departmentId = (int) $filters['department_id'];

            $query->where(function (Builder $builder) use ($departmentId): void {
                $builder->whereHas('manager', fn (Builder $manager) => $manager
                    ->where('department_id', $departmentId))
                    ->orWhereHas('members', fn (Builder $members) => $members
                        ->where('department_id', $departmentId));
            });
        }

        if (filled($filters['employee_id'] ?? null)) {
            $query->whereHas('members', fn (Builder $members) => $members
                ->where('users.id', (int) $filters['employee_id']));
        }

        if (filled($filters['start_date_from'] ?? null)) {
            $query->whereDate('projects.start_date', '>=', $filters['start_date_from']);
        }

        if (filled($filters['start_date_to'] ?? null)) {
            $query->whereDate('projects.start_date', '<=', $filters['start_date_to']);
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
            ->whereHas('projects', fn (Builder $projects) => $projects
                ->whereIn('projects.id', $visibleProjectIds))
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
