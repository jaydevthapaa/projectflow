<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Builder;
use App\Traits\LogsActivity;

class Task extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    public function activityLogTrackedAttributes(): array
    {
        // Status and completion changes are logged by TaskStatusService.
        return ['project_id', 'created_by', 'title', 'description', 'priority', 'deadline', 'estimated_hours'];
    }

    protected $fillable = [
        'project_id',
        'created_by',
        'title',
        'description',
        'status',
        'priority',
        'deadline',
        'estimated_hours',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'estimated_hours' => 'decimal:2',
            'completed_at' => 'datetime',
            'status' => TaskStatus::class,
            'priority' => TaskPriority::class,
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'task_assignees',
            'task_id',
            'user_id'
        )
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TaskAssignee::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(TaskStatusHistory::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(TaskSubmission::class);
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(TaskAttachment::class, 'attachable');
    }

    /**
     * Calculate actual hours from finalized time entries.
     *
     * An entry is finalized when ended_at is not null.
     * Actual hours are derived rather than stored on tasks.
     */
    protected function actualHours(): Attribute
    {
        return Attribute::get(function (): float {
            // Index queries preload this aggregate to avoid one query per row.
            if (array_key_exists('actual_minutes', $this->attributes)) {
                return round((float) ($this->attributes['actual_minutes'] ?? 0) / 60, 2);
            }

            return round(
                (float) $this->timeEntries()
                    ->whereNotNull('ended_at')
                    ->whereNotNull('total_minutes')
                    ->sum('total_minutes') / 60,
                2
            );
        });
    }

    /** Scope tasks to the same visibility rules enforced by TaskPolicy. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->can('view tasks') || ! $user->hasAnyRole([
            'Super Admin', 'Manager', 'Employee', 'Viewer',
        ])) {
            return $query->whereRaw('1 = 0');
        }

        $query->whereHas('project');

        if ($user->hasRole('Employee') && ! $user->hasAnyRole([
            'Super Admin', 'Manager', 'Viewer',
        ])) {
            $query->whereHas('project.members', fn (Builder $members) => $members
                ->where('users.id', $user->getKey()));
        }

        return $query;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(
            'status',
            '!=',
            TaskStatus::Completed->value
        );
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query
            ->whereNotNull('deadline')
            ->whereDate('deadline', '<', today()->toDateString())
            ->where('status', '!=', TaskStatus::Completed->value);
    }

    public function scopeForProject(
        Builder $query,
        Project|int $project
    ): Builder {
        $projectId = $project instanceof Project
            ? $project->getKey()
            : $project;

        return $query->where('project_id', $projectId);
    }
}
