<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ActivityLogger
{
    /**
     * Append one immutable audit event.
     *
     * @param array<string, mixed> $properties
     */
    public function record(
        ?User $actor,
        string $action,
        ?Model $subject = null,
        array $properties = [],
        ?string $description = null
    ): ActivityLog {
        $actor ??= Auth::user();
        $entityLabel = $subject && method_exists($subject, 'activityLogLabel')
            ? $subject->activityLogLabel()
            : ($subject ? class_basename($subject).' #'.$subject->getKey() : 'System event');

        $properties = array_merge([
            'description' => $description ?? $this->defaultDescription($actor, $action, $entityLabel),
            'actor_name' => $actor?->name ?? 'System',
            'actor_email' => $actor?->email,
            'entity_label' => $entityLabel,
        ], $properties);

        $activity = new ActivityLog();
        $activity->user_id = $actor?->getKey();
        $activity->action = $action;
        $activity->subject_type = $subject?->getMorphClass();
        $activity->subject_id = $subject?->getKey();
        $activity->properties = $properties;
        $activity->created_at = now();
        $activity->save();

        return $activity;
    }

    private function defaultDescription(?User $actor, string $action, string $entityLabel): string
    {
        $verb = match (Str::afterLast($action, '.')) {
            'created' => 'created',
            'updated' => 'updated',
            'archived' => 'archived',
            'deleted' => 'deleted',
            'uploaded' => 'uploaded',
            'approved' => 'approved',
            'changes_requested' => 'requested changes for',
            'login' => 'logged in',
            default => str_replace(['.', '_'], ' ', $action),
        };

        return $action === 'auth.login'
            ? ($actor?->name ?? 'A user').' logged in.'
            : ($actor?->name ?? 'System').' '.$verb.' '.$entityLabel.'.';
    }
}
