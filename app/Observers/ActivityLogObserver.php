<?php

namespace App\Observers;

use App\Models\TaskAttachment;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogObserver
{
    public function __construct(private readonly ActivityLogger $logger)
    {
    }

    public function created(Model $model): void
    {
        $actor = Auth::user();
        if (! $actor || ! method_exists($model, 'activityLogSnapshot')) {
            return;
        }

        [$action, $description, $extra] = $this->createdDetails($model, $actor);

        $this->logger->record(
            $actor,
            $action,
            $model,
            array_merge(['after' => $model->activityLogSnapshot()], $extra),
            $description
        );
    }

    public function updating(Model $model): void
    {
        if (method_exists($model, 'captureActivityLogBeforeState')) {
            $model->captureActivityLogBeforeState();
        }
    }

    public function updated(Model $model): void
    {
        $actor = Auth::user();
        if (! $actor || ! method_exists($model, 'activityLogBeforeState')) {
            return;
        }

        $beforeSnapshot = $model->activityLogBeforeState();
        $tracked = $model->activityLogTrackedAttributes();
        $dirty = array_intersect_key($model->getChanges(), array_flip($tracked));

        if ($dirty === []) {
            $model->clearActivityLogBeforeState();
            return;
        }

        $afterSnapshot = $model->activityLogSnapshot();
        $keys = array_keys($dirty);
        $before = array_intersect_key($beforeSnapshot, array_flip($keys));
        $after = array_intersect_key($afterSnapshot, array_flip($keys));

        // Remove equivalent values to avoid logging normalization-only updates.
        foreach ($keys as $key) {
            if (($before[$key] ?? null) === ($after[$key] ?? null)) {
                unset($before[$key], $after[$key]);
            }
        }

        if ($before === [] && $after === []) {
            $model->clearActivityLogBeforeState();
            return;
        }

        [$action, $description] = $this->updatedDetails($model, $actor, $before, $after);

        $this->logger->record($actor, $action, $model, [
            'before' => $before,
            'after' => $after,
        ], $description);

        $model->clearActivityLogBeforeState();
    }

    public function deleted(Model $model): void
    {
        $actor = Auth::user();
        if (! $actor || ! method_exists($model, 'activityLogLabel')) {
            return;
        }

        $isArchived = method_exists($model, 'trashed') && $model->trashed();
        $event = $isArchived ? 'archived' : 'deleted';
        $action = $model->activityLogType().'.'.$event;
        $description = $actor->name.' '.$event.' '.$model->activityLogLabel().'.';

        if ($model instanceof TaskAttachment) {
            $parent = $model->attachable;
            $parentLabel = $parent && method_exists($parent, 'activityLogLabel')
                ? $parent->activityLogLabel()
                : ($parent ? class_basename($parent).' #'.$parent->getKey() : 'an unavailable record');
            $action = 'attachment.deleted';
            $description = $actor->name.' deleted attachment "'.$model->original_name.'" from '.$parentLabel.'.';
        }

        $this->logger->record($actor, $action, $model, [
            'before' => method_exists($model, 'activityLogSnapshot') ? $model->activityLogSnapshot() : [],
        ], $description);
    }

    public function restored(Model $model): void
    {
        $actor = Auth::user();
        if (! $actor || ! method_exists($model, 'activityLogLabel')) {
            return;
        }

        $this->logger->record(
            $actor,
            $model->activityLogType().'.restored',
            $model,
            ['after' => method_exists($model, 'activityLogSnapshot') ? $model->activityLogSnapshot() : []],
            $actor->name.' restored '.$model->activityLogLabel().'.'
        );
    }

    /** @return array{0:string,1:string,2:array<string,mixed>} */
    private function createdDetails(Model $model, User $actor): array
    {
        if ($model instanceof TaskAttachment) {
            $parent = $model->attachable;
            $parentLabel = $parent && method_exists($parent, 'activityLogLabel')
                ? $parent->activityLogLabel()
                : ($parent ? class_basename($parent).' #'.$parent->getKey() : 'a record');

            return ['attachment.uploaded', $actor->name.' uploaded "'.$model->original_name.'" to '.$parentLabel.'.', [
                'parent_type' => $model->attachable_type,
                'parent_id' => $model->attachable_id,
                'parent_label' => $parentLabel,
                'original_name' => $model->original_name,
                'mime_type' => $model->mime_type,
                'size' => $model->size,
            ]];
        }

        if ($model instanceof User) {
            return ['user.created', $actor->name.' created user '.$model->name.' ('.$model->email.').', []];
        }

        if ($model instanceof \App\Models\Project && $model->manager_id) {
            $managerName = User::query()->find($model->manager_id)?->name ?? 'an unavailable manager';

            return [
                'project.created',
                $actor->name.' created '.$model->activityLogLabel().' and assigned it to '.$managerName.'.',
                ['manager_id' => (int) $model->manager_id, 'manager_name' => $managerName],
            ];
        }

        $action = $model->activityLogType().'.created';
        $label = $model->activityLogLabel();

        return [$action, $actor->name.' created '.$label.'.', []];
    }

    /** @param array<string,mixed> $before @param array<string,mixed> $after */
    private function updatedDetails(Model $model, User $actor, array $before, array $after): array
    {
        if ($model instanceof User && array_key_exists('is_active', $after)) {
            $active = (bool) $after['is_active'];
            return [$active ? 'user.activated' : 'user.deactivated', $actor->name.' '.($active ? 'activated ' : 'deactivated ').$model->name.'.'];
        }

        if ($model instanceof \App\Models\Project && array_key_exists('manager_id', $after)) {
            $beforeManager = isset($before['manager_id'])
                ? User::query()->find($before['manager_id'])?->name
                : null;
            $afterManager = isset($after['manager_id'])
                ? User::query()->find($after['manager_id'])?->name
                : null;
            $from = $beforeManager ?? 'Unassigned';
            $to = $afterManager ?? 'Unassigned';

            return [
                'project.manager_changed',
                $actor->name.' changed the manager of '.$model->activityLogLabel().' from '.$from.' to '.$to.'.',
            ];
        }

        if ($model instanceof \App\Models\Department && array_key_exists('department_head_id', $after)) {
            $beforeHead = isset($before['department_head_id'])
                ? User::query()->find($before['department_head_id'])?->name
                : null;
            $afterHead = isset($after['department_head_id'])
                ? User::query()->find($after['department_head_id'])?->name
                : null;
            $from = $beforeHead ?? 'Unassigned';
            $to = $afterHead ?? 'Unassigned';

            return [
                'department.head_changed',
                $actor->name.' changed the head of '.$model->activityLogLabel().' from '.$from.' to '.$to.'.',
            ];
        }

        return [$model->activityLogType().'.updated', $actor->name.' updated '.$model->activityLogLabel().'.'];
    }
}
