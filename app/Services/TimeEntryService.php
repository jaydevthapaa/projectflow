<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TimeEntryService
{
    /**
     * Start a timer. Locking the owning user serializes all time-entry writes
     * for that user, preventing concurrent requests from creating overlaps.
     */
    public function startTimer(User $user, Task $task, ?string $notes = null): TimeEntry
    {
        $startedAt = now();

        return DB::transaction(function () use ($user, $task, $notes, $startedAt): TimeEntry {
            $this->lockUser($user);
            $this->assertNotFuture($startedAt, 'started_at');
            $this->assertNoOverlap($user, $startedAt, null);

            $entry = TimeEntry::query()->create([
                'task_id' => $task->getKey(),
                'user_id' => $user->getKey(),
                'started_at' => $startedAt,
                'break_minutes' => 0,
                'notes' => $this->normalizeNotes($notes),
            ]);

            $this->log($user, $entry, 'time_entry.started', [
                'task_id' => $task->getKey(),
                'started_at' => $startedAt->toDateTimeString(),
            ]);

            return $entry->fresh(['task.project']);
        });
    }

    public function stopTimer(
        User $user,
        TimeEntry $timeEntry,
        int $breakMinutes = 0,
        ?string $notes = null,
        ?CarbonInterface $endedAt = null
    ): TimeEntry {
        $finishTime = $endedAt ? Carbon::parse($endedAt) : now();

        return DB::transaction(function () use ($user, $timeEntry, $breakMinutes, $notes, $finishTime): TimeEntry {
            $this->lockUser($user);

            $entry = TimeEntry::query()
                ->whereKey($timeEntry->getKey())
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($entry->ended_at !== null || $entry->total_minutes !== null) {
                throw ValidationException::withMessages([
                    'time_entry' => 'This timer has already been stopped.',
                ]);
            }

            $this->assertNotFuture($entry->started_at, 'started_at');
            $this->assertNotFuture($finishTime, 'ended_at');
            $totalMinutes = $this->calculateTotalMinutes(
                $entry->started_at,
                $finishTime,
                $breakMinutes
            );
            $this->assertNoOverlap($user, $entry->started_at, $finishTime, $entry->getKey());

            $entry->forceFill([
                'ended_at' => $finishTime,
                'break_minutes' => $breakMinutes,
                'total_minutes' => $totalMinutes,
                'notes' => $this->normalizeNotes($notes) ?? $entry->notes,
            ])->save();

            $this->log($user, $entry, 'time_entry.stopped', [
                'task_id' => $entry->task_id,
                'total_minutes' => $totalMinutes,
                'break_minutes' => $breakMinutes,
            ]);

            return $entry->fresh(['task.project']);
        });
    }

    /** Create a completed manual time entry. */
    public function createManualEntry(User $user, Task $task, array $data): TimeEntry
    {
        $startedAt = Carbon::parse($data['started_at']);
        $endedAt = Carbon::parse($data['ended_at']);
        $breakMinutes = (int) ($data['break_minutes'] ?? 0);

        return DB::transaction(function () use ($user, $task, $data, $startedAt, $endedAt, $breakMinutes): TimeEntry {
            $this->lockUser($user);
            $this->assertNotFuture($startedAt, 'started_at');
            $this->assertNotFuture($endedAt, 'ended_at');
            $totalMinutes = $this->calculateTotalMinutes($startedAt, $endedAt, $breakMinutes);
            $this->assertNoOverlap($user, $startedAt, $endedAt);

            $entry = TimeEntry::query()->create([
                'task_id' => $task->getKey(),
                'user_id' => $user->getKey(),
                'started_at' => $startedAt,
                'ended_at' => $endedAt,
                'break_minutes' => $breakMinutes,
                'total_minutes' => $totalMinutes,
                'notes' => $this->normalizeNotes($data['notes'] ?? null),
            ]);

            $this->log($user, $entry, 'time_entry.manual_created', [
                'task_id' => $task->getKey(),
                'total_minutes' => $totalMinutes,
            ]);

            return $entry->fresh(['task.project']);
        });
    }

    /** Edit a finalized entry without changing its owner or task. */
    public function updateEntry(User $user, TimeEntry $timeEntry, array $data): TimeEntry
    {
        $startedAt = Carbon::parse($data['started_at']);
        $endedAt = Carbon::parse($data['ended_at']);
        $breakMinutes = (int) ($data['break_minutes'] ?? 0);

        return DB::transaction(function () use ($user, $timeEntry, $data, $startedAt, $endedAt, $breakMinutes): TimeEntry {
            // Always lock the entry owner before its entry row. This is the same
            // lock order used by timer/manual creation and avoids lock inversion.
            $snapshot = TimeEntry::query()->findOrFail($timeEntry->getKey());
            $owner = $snapshot->user;

            if ($owner) {
                $this->lockUser($owner);
            } elseif ($user->hasRole('Super Admin')) {
                $this->lockUser($user);
            } else {
                throw ValidationException::withMessages(['time_entry' => 'This entry no longer has an active owner.']);
            }

            $entry = TimeEntry::query()
                ->whereKey($timeEntry->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $entry->user_id !== (int) $snapshot->user_id) {
                throw ValidationException::withMessages(['time_entry' => 'The entry owner changed. Reload and try again.']);
            }

            if ($entry->ended_at === null || $entry->total_minutes === null) {
                throw ValidationException::withMessages([
                    'time_entry' => 'Stop the timer before editing this entry.',
                ]);
            }

            $this->assertNotFuture($startedAt, 'started_at');
            $this->assertNotFuture($endedAt, 'ended_at');
            $totalMinutes = $this->calculateTotalMinutes($startedAt, $endedAt, $breakMinutes);
            if ($owner) {
                $this->assertNoOverlap($owner, $startedAt, $endedAt, $entry->getKey());
            }

            $entry->forceFill([
                'started_at' => $startedAt,
                'ended_at' => $endedAt,
                'break_minutes' => $breakMinutes,
                'total_minutes' => $totalMinutes,
                'notes' => $this->normalizeNotes($data['notes'] ?? null),
            ])->save();

            $this->log($user, $entry, 'time_entry.updated', [
                'task_id' => $entry->task_id,
                'total_minutes' => $totalMinutes,
            ]);

            return $entry->fresh(['task.project']);
        });
    }

    public function deleteEntry(User $user, TimeEntry $timeEntry): void
    {
        DB::transaction(function () use ($user, $timeEntry): void {
            $snapshot = TimeEntry::query()->findOrFail($timeEntry->getKey());
            if ($snapshot->user) {
                $this->lockUser($snapshot->user);
            } else {
                $this->lockUser($user);
            }

            $entry = TimeEntry::query()
                ->whereKey($timeEntry->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $entry->user_id !== (int) $snapshot->user_id) {
                throw ValidationException::withMessages(['time_entry' => 'The entry owner changed. Reload and try again.']);
            }

            $this->log($user, $entry, 'time_entry.deleted', [
                'task_id' => $entry->task_id,
                'entry_user_id' => $entry->user_id,
                'total_minutes' => $entry->total_minutes,
            ]);

            $entry->delete();
        });
    }

    /** Return a display duration for finalized entries and running timers. */
    public function minutesForDisplay(TimeEntry $entry): int
    {
        if ($entry->total_minutes !== null) {
            return (int) $entry->total_minutes;
        }

        if ($entry->ended_at !== null) {
            return 0;
        }

        $elapsed = max(0, intdiv(now()->getTimestamp() - $entry->started_at->getTimestamp(), 60));

        return max(0, $elapsed - (int) $entry->break_minutes);
    }

    /**
     * Estimated-versus-actual summary used by the task page and reports.
     * Variance is actual minus estimated; a positive number is an overrun.
     */
    public function varianceForTask(Task $task): array
    {
        $estimated = $task->estimated_hours === null
            ? null
            : (float) $task->estimated_hours;
        $actual = (float) $task->actual_hours;
        $variance = $estimated === null ? null : round($actual - $estimated, 2);

        return [
            'estimated_hours' => $estimated,
            'actual_hours' => round($actual, 2),
            'variance_hours' => $variance,
            'is_overrun' => $variance !== null && $variance > 0,
        ];
    }

    private function lockUser(User $user): void
    {
        User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
    }

    private function assertNotFuture(CarbonInterface $dateTime, string $field): void
    {
        if (Carbon::parse($dateTime)->isFuture()) {
            throw ValidationException::withMessages([
                $field => 'Time entries cannot use future dates or times.',
            ]);
        }
    }

    private function calculateTotalMinutes(
        CarbonInterface $startedAt,
        CarbonInterface $endedAt,
        int $breakMinutes
    ): int {
        $elapsedSeconds = $endedAt->getTimestamp() - $startedAt->getTimestamp();

        if ($elapsedSeconds <= 0) {
            throw ValidationException::withMessages([
                'ended_at' => 'End time must be after start time.',
            ]);
        }

        $elapsedMinutes = intdiv($elapsedSeconds, 60);

        if ($elapsedMinutes < 1) {
            throw ValidationException::withMessages([
                'ended_at' => 'A time entry must contain at least one elapsed minute.',
            ]);
        }

        if ($breakMinutes < 0 || $breakMinutes > $elapsedMinutes) {
            throw ValidationException::withMessages([
                'break_minutes' => 'Break minutes cannot exceed the elapsed time.',
            ]);
        }

        $total = $elapsedMinutes - $breakMinutes;

        if ($total < 1) {
            throw ValidationException::withMessages([
                'break_minutes' => 'An entry must contain at least one working minute.',
            ]);
        }

        return $total;
    }

    private function assertNoOverlap(
        User $user,
        CarbonInterface $startedAt,
        ?CarbonInterface $endedAt,
        ?int $exceptEntryId = null
    ): void {
        $query = TimeEntry::query()
            ->where('user_id', $user->getKey())
            ->where('started_at', '<', $endedAt?->toDateTimeString() ?? '9999-12-31 23:59:59')
            ->where(function ($builder) use ($startedAt): void {
                $builder->whereNull('ended_at')
                    ->orWhere('ended_at', '>', $startedAt->toDateTimeString());
            });

        if ($exceptEntryId !== null) {
            $query->where('id', '!=', $exceptEntryId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'started_at' => 'This time period overlaps another time entry for your account.',
            ]);
        }
    }

    private function normalizeNotes(?string $notes): ?string
    {
        $notes = $notes === null ? null : trim($notes);

        return $notes === '' ? null : $notes;
    }

    private function log(User $actor, TimeEntry $entry, string $action, array $properties): void
    {
        ActivityLog::query()->create([
            'user_id' => $actor->getKey(),
            'action' => $action,
            'subject_type' => TimeEntry::class,
            'subject_id' => $entry->getKey(),
            'properties' => $properties,
        ]);
    }
}
