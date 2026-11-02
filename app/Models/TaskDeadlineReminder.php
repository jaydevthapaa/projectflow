<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskDeadlineReminder extends Model
{
    protected $fillable = [
        'task_id',
        'user_id',
        'reminder_type',
        'deadline_date',
        'notified_at',
    ];

    protected function casts(): array
    {
        return [
            'deadline_date' => 'date',
            'notified_at' => 'datetime',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
