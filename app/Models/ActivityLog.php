<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    /**
     * Activity logs are append-only and have no updated_at column.
     */

    use HasFactory;
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'properties',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new \LogicException(
                'Activity log records cannot be updated.'
            );
        });

        static::deleting(function (): void {
            throw new \LogicException(
                'Activity log records cannot be deleted.'
            );
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    protected function description(): Attribute
    {
        return Attribute::get(function (): string {
            $properties = $this->properties ?? [];
            if (filled($properties['description'] ?? null)) {
                return (string) $properties['description'];
            }

            $actor = $properties['actor_name'] ?? $this->user?->name ?? 'A user';
            $taskLabel = 'Task #'.($this->subject_id ?? 'unknown');

            return match ($this->action) {
                'task.status_initialized' => $actor.' initialized '.$taskLabel.' in '.Str::headline((string) ($properties['to_status'] ?? 'backlog')).'.',
                'task.status_changed' => $actor.' changed '.$taskLabel.' from '.Str::headline((string) ($properties['from_status'] ?? 'unknown')).' to '.Str::headline((string) ($properties['to_status'] ?? 'unknown')).'.',
                'task.submitted_for_review' => $actor.' submitted '.$taskLabel.' for review.',
                'task.submission_approved' => $actor.' approved the submission for '.$taskLabel.'.',
                'task.submission_changes_requested' => $actor.' requested changes for '.$taskLabel.'.',
                'task.comment_added' => $actor.' added a comment to '.$taskLabel.'.',
                'task.assignee_changed' => $actor.' changed the assignees for '.$taskLabel.'.',
                'time_entry.started' => $actor.' started a timer for '.$taskLabel.'.',
                'time_entry.stopped' => $actor.' stopped a timer for '.$taskLabel.'.',
                'time_entry.manual_created' => $actor.' added a manual time entry for '.$taskLabel.'.',
                default => $actor.' · '.Str::headline(str_replace('.', ' ', (string) $this->action)).' · '.($properties['entity_label'] ?? class_basename((string) $this->subject_type).' #'.$this->subject_id),
            };
        });
    }
}
