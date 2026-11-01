<?php

namespace App\Policies;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            'Super Admin',
            'Manager',
            'Employee',
            'Viewer',
        ]) && $user->can('view tasks');
    }

    public function view(User $user, Task $task): bool
    {
        if (! $user->can('view tasks') || ! $task->project) {
            return false;
        }

        if ($user->hasAnyRole(['Super Admin', 'Manager', 'Viewer'])) {
            return true;
        }

        return $user->hasRole('Employee')
            && $task->project()
                ->whereHas('members', fn ($members) => $members
                    ->where('users.id', $user->getKey()))
                ->exists();
    }

    public function create(User $user, Project $project): bool
    {
        if (! $user->can('create tasks')) {
            return false;
        }

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        return $user->hasRole('Manager')
            && $user->can('edit projects')
            && (int) $project->manager_id === (int) $user->getKey();
    }

    public function update(User $user, Task $task): bool
    {
        if (! $task->project || ! $user->can('edit tasks')) {
            return false;
        }

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        return $user->hasRole('Manager')
            && (int) $task->project->manager_id === (int) $user->getKey();
    }


    public function assign(User $user, Task $task): bool
    {
        if (! $task->project || ! $user->can('assign tasks')) {
            return false;
        }

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        return $user->hasRole('Manager')
            && $user->can('edit tasks')
            && (int) $task->project->manager_id === (int) $user->getKey();
    }

    public function delete(User $user, Task $task): bool
    {
        return $task->project !== null
            && $user->hasRole('Super Admin')
            && $user->can('delete tasks');
    }

    public function changeStatus(
        User $user,
        Task $task,
        TaskStatus $newStatus
    ): bool {
        if (! $task->project
            || ! $this->view($user, $task)
            || ! $user->can('change task status')) {
            return false;
        }

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if ($user->hasRole('Manager')) {
            return (int) $task->project->manager_id === (int) $user->getKey();
        }

        if (! $user->hasRole('Employee')) {
            return false;
        }

        $isAssignedToUser = $task->assignees()
            ->whereKey($user->getKey())
            ->exists();

        if (! $isAssignedToUser) {
            return false;
        }

        // Employees may advance their own work, but cannot approve it.
        $employeeTransitions = match ($task->status) {
            TaskStatus::Assigned => [TaskStatus::InProgress],
            TaskStatus::InProgress => [TaskStatus::UnderReview],
            TaskStatus::ChangesRequired => [TaskStatus::InProgress],
            default => [],
        };

        return in_array($newStatus, $employeeTransitions, true);
    }

    public function comment(User $user, Task $task): bool
    {
        if (
            ! $task->project
            || ! $user->can('comment on tasks')
            || ! $this->view($user, $task)
        ) {
            return false;
        }

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if ($user->hasRole('Manager')) {
            return (int) $task->project->manager_id === (int) $user->getKey();
        }

        return $user->hasRole('Employee');
    }
}
