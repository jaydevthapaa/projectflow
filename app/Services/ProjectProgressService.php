<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Project;

class ProjectProgressService
{
    /**
     * Calculate project progress from its non-deleted tasks.
     *
     * The project index should eager-load tasks_count and
     * completed_tasks_count so this method does not create N+1 queries.
     */
    public function calculate(Project $project): float
    {
        $attributes = $project->getAttributes();

        if (
            array_key_exists('tasks_count', $attributes)
            && array_key_exists('completed_tasks_count', $attributes)
        ) {
            return $this->calculateFromCounts(
                (int) $attributes['tasks_count'],
                (int) $attributes['completed_tasks_count']
            );
        }

        $totalTasks = $project->tasks()->count();
        $completedTasks = $project->tasks()
            ->where('status', TaskStatus::Completed->value)
            ->count();

        return $this->calculateFromCounts($totalTasks, $completedTasks);
    }

    public function calculateFromCounts(int $totalTasks, int $completedTasks): float
    {
        if ($totalTasks <= 0) {
            return 0.0;
        }

        $completedTasks = min(max($completedTasks, 0), $totalTasks);

        return round(($completedTasks / $totalTasks) * 100, 2);
    }
}
