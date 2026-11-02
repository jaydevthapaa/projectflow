<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

class TimeEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'task_id',
        'user_id',
        'started_at',
        'ended_at',
        'break_minutes',
        'total_minutes',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'break_minutes' => 'integer',
            'total_minutes' => 'integer',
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

    /**
     * Finalize a time entry and calculate its duration.
     */
    public function finalize(?CarbonInterface $endedAt = null): static
    {
        if (! $this->exists) {
            throw new LogicException(
                'A time entry must be saved before it can be finalized.'
            );
        }

        DB::transaction(function () use ($endedAt): void {
            $entry = static::query()
                ->lockForUpdate()
                ->findOrFail($this->getKey());

            if (
                $entry->ended_at !== null ||
                $entry->total_minutes !== null
            ) {
                throw new LogicException(
                    'This time entry has already been finalized.'
                );
            }

            $finishTime = $endedAt ?? now();

            $elapsedSeconds = $finishTime->getTimestamp()
                - $entry->started_at->getTimestamp();

            if ($elapsedSeconds <= 0) {
                throw new InvalidArgumentException(
                    'End time must be after start time.'
                );
            }

            $elapsedMinutes = intdiv($elapsedSeconds, 60);

            if ($elapsedMinutes < 1) {
                throw new InvalidArgumentException(
                    'A time entry must have at least one elapsed minute.'
                );
            }

            $breakMinutes = (int) $entry->break_minutes;

            if (
                $breakMinutes < 0 ||
                $breakMinutes > $elapsedMinutes
            ) {
                throw new InvalidArgumentException(
                    'Break duration cannot exceed elapsed time.'
                );
            }

            $totalMinutes = $elapsedMinutes - $breakMinutes;

            $entry->forceFill([
                'ended_at' => $finishTime,
                'total_minutes' => $totalMinutes,
            ])->save();
        });

        return $this->refresh();
    }
}
