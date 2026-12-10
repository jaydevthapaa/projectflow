<?php

namespace App\Http\Controllers;

use App\Http\Requests\TimeEntries\StartTaskTimerRequest;
use App\Http\Requests\TimeEntries\StopTaskTimerRequest;
use App\Http\Requests\TimeEntries\StoreManualTimeEntryRequest;
use App\Http\Requests\TimeEntries\UpdateTimeEntryRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Services\TimeEntryService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TimeEntryController extends Controller
{
    public function __construct(private readonly TimeEntryService $timeEntryService) {}

    public function myTime(Request $request): View
    {
        Gate::authorize('viewAny', TimeEntry::class);

        $validated = $request->validate([
            'week' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $anchor = Carbon::parse($validated['week'] ?? today()->toDateString())
            ->startOfWeek(Carbon::MONDAY);
        $weekEnd = $anchor->copy()->endOfWeek(Carbon::SUNDAY);

        $entries = TimeEntry::query()
            ->where('user_id', $request->user()->getKey())
            ->whereBetween('started_at', [
                $anchor->copy()->startOfDay(),
                $weekEnd->copy()->endOfDay(),
            ])
            ->with(['task.project'])
            ->orderByDesc('started_at')
            ->get();

        $days = collect(range(0, 6))->map(function (int $offset) use ($anchor, $entries): array {
            $date = $anchor->copy()->addDays($offset);
            $dayEntries = $entries->filter(
                fn(TimeEntry $entry): bool => $entry->started_at->toDateString() === $date->toDateString()
            )->values();

            return [
                'date' => $date,
                'entries' => $dayEntries,
                'total_minutes' => $dayEntries->sum(
                    fn(TimeEntry $entry): int => $this->timeEntryService->minutesForDisplay($entry)
                ),
            ];
        });

        $entries->each(function (TimeEntry $entry): void {
            $entry->setAttribute('display_minutes', $this->timeEntryService->minutesForDisplay($entry));
        });

        $weeklyMinutes = $entries->sum(
            fn(TimeEntry $entry): int => (int) $entry->display_minutes
        );
        $activeTimer = TimeEntry::query()
            ->where('user_id', $request->user()->getKey())
            ->whereNull('ended_at')
            ->with('task.project')
            ->first();
        $trackableTasks = $request->user()->hasRole('Employee')
            ? Task::query()
            ->where('status', \App\Enums\TaskStatus::InProgress->value)

            // Employee must be assigned to the task
            ->whereHas('assignees', function ($query) use ($request) {
                $query->where('users.id', $request->user()->getKey());
            })

            // Employee must also belong to the project
            ->whereHas('project.members', function ($query) use ($request) {
                $query->where('users.id', $request->user()->getKey());
            })

            ->with('project')
            ->orderBy('title')
            ->get()
            : collect();

        return view('time-entries.my-time', [
            'entries' => $entries,
            'days' => $days,
            'weekStart' => $anchor,
            'weekEnd' => $weekEnd,
            'weeklyMinutes' => $weeklyMinutes,
            'activeTimer' => $activeTimer,
            'trackableTasks' => $trackableTasks,
            'previousWeek' => $anchor->copy()->subWeek(),
            'nextWeek' => $anchor->copy()->addWeek(),
            'isCurrentWeek' => $anchor->toDateString() === today()->startOfWeek(Carbon::MONDAY)->toDateString(),
        ]);
    }

    public function projectIndex(Project $project): View
    {
        Gate::authorize('viewProjectEntries', [TimeEntry::class, $project]);

        $entries = TimeEntry::query()
            ->whereHas('task', fn($query) => $query->where('project_id', $project->getKey()))
            ->with(['task', 'user'])
            ->latest('started_at')
            ->paginate(25);

        $totalMinutes = TimeEntry::query()
            ->whereHas('task', fn($query) => $query->where('project_id', $project->getKey()))
            ->whereNotNull('total_minutes')
            ->sum('total_minutes');

        return view('projects.time-entries.index', compact('project', 'entries', 'totalMinutes'));
    }

    public function start(StartTaskTimerRequest $request, Task $task): RedirectResponse
    {
        $this->timeEntryService->startTimer(
            $request->user(),
            $task,
            $request->validated('notes')
        );

        $destination = $request->validated('return_to') === 'my-time'
            ? redirect()->route('my-time')
            : redirect()->route('tasks.show', $task);

        return $destination->with('success', 'Timer started successfully.');
    }

    public function stop(StopTaskTimerRequest $request, TimeEntry $timeEntry): RedirectResponse
    {
        $this->timeEntryService->stopTimer(
            $request->user(),
            $timeEntry,
            (int) $request->validated('break_minutes'),
            $request->validated('notes')
        );

        return redirect()->back()->with('success', 'Timer stopped and time entry saved.');
    }

    public function storeManual(StoreManualTimeEntryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $task = Task::query()->findOrFail($data['task_id']);
        $entry = $this->timeEntryService->createManualEntry($request->user(), $task, $data);

        return redirect()->route('my-time', ['week' => $entry->started_at->startOfWeek()->toDateString()])
            ->with('success', 'Manual time entry added successfully.');
    }

    public function update(UpdateTimeEntryRequest $request, TimeEntry $timeEntry): RedirectResponse
    {
        $entry = $this->timeEntryService->updateEntry(
            $request->user(),
            $timeEntry,
            $request->validated()
        );

        return redirect()->route('my-time', ['week' => $entry->started_at->startOfWeek()->toDateString()])
            ->with('success', 'Time entry updated successfully.');
    }

    public function destroy(Request $request, TimeEntry $timeEntry): RedirectResponse
    {
        Gate::authorize('delete', $timeEntry);
        $this->timeEntryService->deleteEntry($request->user(), $timeEntry);

        return redirect()->back()->with('success', 'Time entry deleted successfully.');
    }
}
