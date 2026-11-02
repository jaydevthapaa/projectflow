<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class AttachmentPolicy
{
    public function create(User $user, Model $attachable): bool
    {
        if (! $user->is_active || ! $user->can('upload attachments')) {
            return false;
        }

        if ($attachable instanceof Project) {
            return Gate::forUser($user)->allows('uploadAttachment', $attachable);
        }

        if ($attachable instanceof Task) {
            return Gate::forUser($user)->allows('uploadAttachment', $attachable);
        }

        if ($attachable instanceof TaskComment) {
            $task = $attachable->task;

            if (! $task || ! Gate::forUser($user)->allows('uploadAttachment', $task)) {
                return false;
            }

            return (int) $attachable->user_id === (int) $user->getKey()
                || $this->isProjectManagerOrAdmin($user, $task);
        }

        if ($attachable instanceof TaskSubmission) {
            $task = $attachable->task;

            if (! $task || ! Gate::forUser($user)->allows('uploadAttachment', $task)) {
                return false;
            }

            return (int) $attachable->submitted_by === (int) $user->getKey()
                || $this->isProjectManagerOrAdmin($user, $task);
        }

        return false;
    }

    public function view(User $user, TaskAttachment $attachment): bool
    {
        if (! $user->is_active) {
            return false;
        }

        $attachable = $attachment->attachable;

        if ($attachable instanceof Project) {
            return Gate::forUser($user)->allows('view', $attachable);
        }

        if ($attachable instanceof Task) {
            return Gate::forUser($user)->allows('view', $attachable);
        }

        if ($attachable instanceof TaskComment) {
            return $attachable->task !== null
                && Gate::forUser($user)->allows('view', $attachable->task);
        }

        if ($attachable instanceof TaskSubmission) {
            return $attachable->task !== null
                && Gate::forUser($user)->allows('view', $attachable->task);
        }

        return false;
    }

    public function delete(User $user, TaskAttachment $attachment): bool
    {
        if (! $user->is_active) {
            return false;
        }

        // The uploader may remove their own file even if project membership
        // later changes. Manager/admin deletion is scoped to project ownership.
        if ((int) $attachment->uploaded_by === (int) $user->getKey()) {
            return true;
        }

        $attachable = $attachment->attachable;
        $project = $this->projectFor($attachable);

        if (! $project || ! $user->can('delete attachments')) {
            return false;
        }

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        return $user->hasRole('Manager')
            && (int) $project->manager_id === (int) $user->getKey();
    }

    private function isProjectManagerOrAdmin(User $user, Task $task): bool
    {
        if ($user->hasRole('Super Admin')) {
            return true;
        }

        return $user->hasRole('Manager')
            && (int) $task->project?->manager_id === (int) $user->getKey();
    }

    private function projectFor(?Model $attachable): ?Project
    {
        if ($attachable instanceof Project) {
            return $attachable;
        }

        if ($attachable instanceof Task) {
            return $attachable->project;
        }

        if ($attachable instanceof TaskComment || $attachable instanceof TaskSubmission) {
            return $attachable->task?->project;
        }

        return null;
    }
}
