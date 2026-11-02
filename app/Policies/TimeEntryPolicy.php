<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;

class TimeEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active
            && $user->can('view time entries')
            && $user->hasAnyRole(['Super Admin', 'Manager', 'Employee']);
    }

    public function view(User $user, TimeEntry $timeEntry): bool
    {
        if (! $user->is_active || ! $user->can('view time entries') || ! $timeEntry->task?->project) {
            return false;
        }

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if ($user->hasRole('Manager')) {
            return (int) $timeEntry->task->project->manager_id === (int) $user->getKey();
        }

        return $user->hasRole('Employee')
            && (int) $timeEntry->user_id === (int) $user->getKey();
    }

    public function stop(User $user, TimeEntry $timeEntry): bool
    {
        return $user->is_active
            && $user->hasRole('Employee')
            && $user->can('manage time entries')
            && (int) $timeEntry->user_id === (int) $user->getKey()
            && $timeEntry->ended_at === null;
    }

    public function update(User $user, TimeEntry $timeEntry): bool
    {
        if (! $user->is_active || ! $user->can('manage time entries')) {
            return false;
        }

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        return $user->hasRole('Employee')
            && (int) $timeEntry->user_id === (int) $user->getKey();
    }

    public function delete(User $user, TimeEntry $timeEntry): bool
    {
        return $this->update($user, $timeEntry);
    }

    public function viewProjectEntries(User $user, Project $project): bool
    {
        if (! $user->is_active || ! $user->can('view time entries')) {
            return false;
        }

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        return $user->hasRole('Manager')
            && (int) $project->manager_id === (int) $user->getKey();
    }
}
