<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TaskStatusHistory extends Model
{
    /**
     * The database table uses a singular "history" name.
     */

    use HasFactory;
    protected $table = 'task_status_history';

    /**
     * This table has created_at but no updated_at column.
     */
    public $timestamps = false;

    protected $fillable = [
        'task_id',
        'changed_by',
        'from_status',
        'to_status',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $history): void {
            $history->created_at ??= now();
        });

        static::updating(function (): void {
            throw new \LogicException(
                'Task status history records cannot be updated.'
            );
        });

        static::deleting(function (): void {
            throw new \LogicException(
                'Task status history records cannot be deleted.'
            );
        });
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
