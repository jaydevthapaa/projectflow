<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use App\Enums\ProjectStatus;
use App\Services\ProjectProgressService;
use Illuminate\Database\Eloquent\Casts\Attribute;

use App\Traits\LogsActivity;

class Project extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    public function activityLogTrackedAttributes(): array
    {
        return ['name', 'description', 'manager_id', 'start_date', 'end_date', 'status'];
    }

    protected $fillable = [
        'name',
        'description',
        'manager_id',
        'start_date',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => ProjectStatus::class,
        ];
    }

    /** Scope projects to the same visibility rules enforced by ProjectPolicy. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->can('view projects') || ! $user->hasAnyRole([
            'Super Admin', 'Manager', 'Employee', 'Viewer',
        ])) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('Employee') && ! $user->hasAnyRole([
            'Super Admin', 'Manager', 'Viewer',
        ])) {
            $query->whereHas('members', fn (Builder $members) => $members
                ->where('users.id', $user->getKey()));
        }

        return $query;
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'project_members',
            'project_id',
            'user_id'
        )->withTimestamps();
    }

    public function projectMembers(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(TaskAttachment::class, 'attachable');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    protected function progressPercentage(): Attribute
    {
        return Attribute::get(
            fn (): float => app(ProjectProgressService::class)->calculate($this)
        );
    }
}
