<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            'Super Admin',
            'Manager',
            'Employee',
            'Viewer',
        ]) && $user->can('view projects');
    }

    public function view(User $user, Project $project): bool
    {
        if (! $user->can('view projects')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Admin', 'Manager', 'Viewer'])) {
            return true;
        }

        return $user->hasRole('Employee')
            && $project->members()->whereKey($user->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Manager'])
            && $user->can('create projects');
    }

    public function update(User $user, Project $project): bool
    {
        if (! $user->can('edit projects')) {
            return false;
        }

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        return $user->hasRole('Manager')
            && (int) $project->manager_id === (int) $user->getKey();
    }

    public function manageMembers(User $user, Project $project): bool
    {
        return $this->update($user, $project)
            && $user->can('manage project members');
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->hasRole('Super Admin')
            && $user->can('delete projects');
    }

    public function uploadAttachment(User $user, Project $project): bool
    {
        if (! $user->is_active || ! $user->can('upload attachments')
            || ! $this->view($user, $project)) {
            return false;
        }

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if ($user->hasRole('Manager')) {
            return (int) $project->manager_id === (int) $user->getKey();
        }

        return $user->hasRole('Employee')
            && $project->members()->whereKey($user->getKey())->exists();
    }

    public function viewTimeEntries(User $user, Project $project): bool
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
