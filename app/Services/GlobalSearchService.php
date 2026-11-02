<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Gate;

class GlobalSearchService
{
    /**
     * Search only records visible through the application's existing policies.
     * The SQL visibility scopes are applied before matching or limiting results.
     *
     * @return array{query: string, groups: array<string, array<int, array<string, string>>>, total: int}
     */
    public function search(User $user, string $term): array
    {
        $term = trim($term);
        $pattern = $this->likePrefix($term);
        $contains = $this->likeContains($term);

        $projects = Project::query()
            ->visibleTo($user)
            ->where(function (Builder $query) use ($pattern, $contains): void {
                $query->where('projects.name', 'like', $pattern)
                    ->orWhere('projects.description', 'like', $contains);
            })
            ->orderBy('projects.name')
            ->limit(5)
            ->get(['id', 'name', 'description']);

        $tasks = Task::query()
            ->visibleTo($user)
            ->where(function (Builder $query) use ($pattern, $contains): void {
                $query->where('tasks.title', 'like', $pattern)
                    ->orWhere('tasks.description', 'like', $contains);
            })
            ->with('project:id,name')
            ->orderBy('tasks.title')
            ->limit(5)
            ->get(['id', 'project_id', 'title', 'description']);

        $users = collect();

        // UserPolicy::viewAny currently grants user-directory visibility only
        // to Super Admin. Search follows that policy instead of broader role names.
        if (Gate::forUser($user)->allows('viewAny', User::class)) {
            $users = User::query()
                ->where(function (Builder $query) use ($pattern): void {
                    $query->where('users.name', 'like', $pattern)
                        ->orWhere('users.email', 'like', $pattern);
                })
                ->orderBy('users.name')
                ->limit(5)
                ->get(['id', 'name', 'email', 'is_active']);
        }

        $documents = $this->visibleAttachmentsQuery($user)
            ->where('task_attachments.disk', 'private')
            ->whereNotNull('task_attachments.original_name')
            ->where('task_attachments.original_name', 'like', $contains)
            ->with(['attachable' => function (MorphTo $morphTo): void {
                $morphTo->morphWith([
                    Project::class => [],
                    Task::class => ['project:id,name'],
                    TaskComment::class => ['task.project:id,name'],
                    TaskSubmission::class => ['task.project:id,name'],
                ]);
            }])
            ->orderBy('task_attachments.original_name')
            ->limit(5)
            ->get(['id', 'attachable_type', 'attachable_id', 'original_name', 'uploaded_at']);

        $groups = [
            'projects' => $projects->map(fn (Project $project): array => [
                'title' => $project->name,
                'subtitle' => 'Project',
                'url' => route('projects.show', $project),
            ])->values()->all(),
            'tasks' => $tasks->map(fn (Task $task): array => [
                'title' => $task->title,
                'subtitle' => 'Task · '.($task->project?->name ?? 'Project unavailable'),
                'url' => route('tasks.show', $task),
            ])->values()->all(),
            'users' => $users->map(fn (User $target): array => [
                'title' => $target->name,
                'subtitle' => $target->email.($target->is_active ? '' : ' · Inactive'),
                'url' => route('admin.users.show', $target),
            ])->values()->all(),
            'documents' => $documents->map(function (TaskAttachment $attachment): array {
                return [
                    'title' => $attachment->original_name,
                    'subtitle' => $this->attachmentContext($attachment),
                    'url' => route('attachments.download', $attachment),
                ];
            })->values()->all(),
        ];

        return [
            'query' => $term,
            'groups' => $groups,
            'total' => collect($groups)->sum(fn (array $items): int => count($items)),
        ];
    }

    private function visibleProjectsQuery(User $user): Builder
    {
        return Project::query()->visibleTo($user)->select('projects.id');
    }

    private function visibleTasksQuery(User $user): Builder
    {
        return Task::query()->visibleTo($user)->select('tasks.id');
    }

    private function visibleAttachmentsQuery(User $user): Builder
    {
        $projectIds = $this->visibleProjectsQuery($user);
        $taskIds = $this->visibleTasksQuery($user);
        $commentIds = TaskComment::query()
            ->whereIn('task_comments.task_id', $taskIds)
            ->select('task_comments.id');
        $submissionIds = TaskSubmission::query()
            ->whereIn('task_submissions.task_id', $taskIds)
            ->select('task_submissions.id');

        $projectMorph = (new Project())->getMorphClass();
        $taskMorph = (new Task())->getMorphClass();
        $commentMorph = (new TaskComment())->getMorphClass();
        $submissionMorph = (new TaskSubmission())->getMorphClass();

        return TaskAttachment::query()->where(function (Builder $query) use (
            $projectMorph,
            $taskMorph,
            $commentMorph,
            $submissionMorph,
            $projectIds,
            $taskIds,
            $commentIds,
            $submissionIds,
        ): void {
            $query->where(function (Builder $parent) use ($projectMorph, $projectIds): void {
                $parent->where('attachable_type', $projectMorph)
                    ->whereIn('attachable_id', $projectIds);
            })->orWhere(function (Builder $parent) use ($taskMorph, $taskIds): void {
                $parent->where('attachable_type', $taskMorph)
                    ->whereIn('attachable_id', $taskIds);
            })->orWhere(function (Builder $parent) use ($commentMorph, $commentIds): void {
                $parent->where('attachable_type', $commentMorph)
                    ->whereIn('attachable_id', $commentIds);
            })->orWhere(function (Builder $parent) use ($submissionMorph, $submissionIds): void {
                $parent->where('attachable_type', $submissionMorph)
                    ->whereIn('attachable_id', $submissionIds);
            });
        });
    }

    private function attachmentContext(TaskAttachment $attachment): string
    {
        $parent = $attachment->attachable;

        if ($parent instanceof Project) {
            return 'Project · '.$parent->name;
        }

        if ($parent instanceof Task) {
            return 'Task · '.$parent->title;
        }

        if ($parent instanceof TaskComment) {
            return 'Task comment · '.($parent->task?->title ?? 'Task');
        }

        if ($parent instanceof TaskSubmission) {
            return 'Task submission · '.($parent->task?->title ?? 'Task');
        }

        return 'Document';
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
