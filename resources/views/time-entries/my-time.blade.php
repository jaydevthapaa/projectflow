<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">My Time</h2>
                <p class="mt-1 text-sm text-gray-500">Track your work, review your weekly hours and manage your own entries.</p>
            </div>
            <div class="text-sm text-gray-600">{{ $weekStart->format('M d') }} – {{ $weekEnd->format('M d, Y') }}</div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
            <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
            <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <p class="font-semibold">Please correct the following:</p>
                <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
            @endif

            @if ($activeTimer)
            <section class="rounded-lg border border-indigo-200 bg-indigo-50 p-5 shadow-sm">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">Timer currently running</p>
                        <h3 class="mt-1 text-lg font-semibold text-indigo-950">{{ $activeTimer->task?->title ?? 'Task unavailable' }}</h3>
                        <p class="mt-1 text-sm text-indigo-800">{{ $activeTimer->task?->project?->name }} · Started {{ $activeTimer->started_at->format('M d, Y g:i A') }}</p>
                        @if ($activeTimer->notes)<p class="mt-1 text-sm text-indigo-800">{{ $activeTimer->notes }}</p>@endif
                    </div>
                    <form method="POST" action="{{ route('time-entries.stop', $activeTimer) }}" class="flex flex-wrap items-end gap-2">
                        @csrf
                        <div>
                            <label for="active-break" class="mb-1 block text-xs font-medium text-indigo-900">Break minutes</label>
                            <input id="active-break" name="break_minutes" type="number" min="0" max="1440" value="0" required class="w-28 rounded-md border-indigo-200 text-sm">
                        </div>
                        <div>
                            <label for="active-notes" class="mb-1 block text-xs font-medium text-indigo-900">Notes</label>
                            <input id="active-notes" name="notes" type="text" maxlength="2000" value="{{ old('notes', $activeTimer->notes) }}" class="w-48 rounded-md border-indigo-200 text-sm">
                        </div>
                        <button type="submit" class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Stop timer</button>
                    </form>
                </div>
            </section>
            @endif

            <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-sm text-gray-500">This week</p>
                    <p class="mt-1 text-2xl font-semibold text-gray-900">{{ intdiv($weeklyMinutes, 60) }}h {{ $weeklyMinutes % 60 }}m</p>
                </div>
                <div class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-sm text-gray-500">Entries this week</p>
                    <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $entries->count() }}</p>
                </div>
                <div class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-sm text-gray-500">Active timer</p>
                    <p class="mt-1 text-2xl font-semibold {{ $activeTimer ? 'text-indigo-700' : 'text-gray-900' }}">{{ $activeTimer ? 'Running' : 'None' }}</p>
                </div>
            </section>


            @if ($trackableTasks->isNotEmpty() && ! $activeTimer)

            {{-- Automatic Time Tracking --}}
            <section class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">

                <h3 class="text-base font-semibold text-gray-900">
                    Automatic Time Tracking
                </h3>

                <p class="mt-1 text-sm text-gray-500">
                    Select an assigned task and start the timer.
                    Your working time will be calculated automatically when you stop it.
                </p>

                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">

                    @foreach ($trackableTasks as $task)

                    <form method="POST"
                        action="{{ route('tasks.time-entries.start', $task) }}"
                        class="rounded-lg border border-gray-200 p-4">

                        @csrf

                        <div class="mb-4">
                            <h4 class="font-semibold text-gray-900">
                                {{ $task->title }}
                            </h4>

                            <p class="mt-1 text-sm text-gray-500">
                                {{ $task->project?->name }}
                            </p>
                        </div>

                        <label for="timer-notes-{{ $task->id }}"
                            class="mb-1 block text-sm font-medium text-gray-700">
                            Work notes (optional)
                        </label>

                        <input
                            id="timer-notes-{{ $task->id }}"
                            type="text"
                            name="notes"
                            maxlength="2000"
                            placeholder="Describe your work..."
                            class="mb-4 block w-full rounded-md border-gray-300 text-sm">

                        <input type="hidden" name="return_to" value="my-time">

                        <button type="submit"
                            class="w-full rounded-md bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">

                            <span>▶ Start Timer</span>

                        </button>

                    </form>

                    @endforeach

                </div>
            </section>


            {{-- Manual Time Entry --}}
            <section class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">

                <h3 class="text-base font-semibold text-gray-900">
                    Manual Time Entry
                </h3>

                <p class="mt-1 text-sm text-gray-500">
                    Record previously completed work by entering
                    its start and end times manually.
                </p>

                <form method="POST"
                    action="{{ route('time-entries.manual.store') }}"
                    class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-5">

                    @csrf

                    <div class="lg:col-span-2">
                        <label for="manual-task"
                            class="mb-1 block text-sm font-medium text-gray-700">
                            Task
                        </label>

                        <select id="manual-task"
                            name="task_id"
                            required
                            class="block w-full rounded-md border-gray-300 text-sm">

                            <option value="">Select assigned task</option>

                            @foreach ($trackableTasks as $task)
                            <option value="{{ $task->id }}">
                                {{ $task->title }} — {{ $task->project?->name }}
                            </option>
                            @endforeach

                        </select>

                        @error('task_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="manual-start"
                            class="mb-1 block text-sm font-medium text-gray-700">
                            Start time
                        </label>

                        <input id="manual-start"
                            name="started_at"
                            type="datetime-local"
                            value="{{ old('started_at') }}"
                            required
                            class="block w-full rounded-md border-gray-300 text-sm">

                        @error('started_at')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="manual-end"
                            class="mb-1 block text-sm font-medium text-gray-700">
                            End time
                        </label>

                        <input id="manual-end"
                            name="ended_at"
                            type="datetime-local"
                            value="{{ old('ended_at') }}"
                            required
                            class="block w-full rounded-md border-gray-300 text-sm">

                        @error('ended_at')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="manual-break"
                            class="mb-1 block text-sm font-medium text-gray-700">
                            Break minutes
                        </label>

                        <input id="manual-break"
                            name="break_minutes"
                            type="number"
                            min="0"
                            max="1440"
                            value="{{ old('break_minutes', 0) }}"
                            required
                            class="block w-full rounded-md border-gray-300 text-sm">
                    </div>

                    <div class="md:col-span-2 lg:col-span-4">
                        <label for="manual-notes"
                            class="mb-1 block text-sm font-medium text-gray-700">
                            Work notes
                        </label>

                        <input id="manual-notes"
                            name="notes"
                            type="text"
                            maxlength="2000"
                            value="{{ old('notes') }}"
                            class="block w-full rounded-md border-gray-300 text-sm"
                            placeholder="What did you work on?">
                    </div>

                    <div class="flex items-end">
                        <button type="submit"
                            class="w-full rounded-md bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-gray-700">

                            Save Manual Entry

                        </button>
                    </div>

                </form>
            </section>

            @endif


            <section class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-base font-semibold text-gray-900">Weekly timesheet</h3>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('my-time', ['week' => $previousWeek->toDateString()]) }}" class="rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">Previous</a>
                        @if (! $isCurrentWeek)
                        <a href="{{ route('my-time') }}" class="rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">This week</a>
                        @endif
                        <a href="{{ route('my-time', ['week' => $nextWeek->toDateString()]) }}" class="rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">Next</a>
                    </div>
                </div>

                <div class="mt-4 space-y-4">
                    @foreach ($days as $day)
                    <div class="rounded-md border border-gray-200">
                        <div class="flex items-center justify-between gap-3 bg-gray-50 px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $day['date']->format('l, M d') }}</div>
                            <div class="text-sm font-semibold text-gray-700">{{ intdiv($day['total_minutes'], 60) }}h {{ $day['total_minutes'] % 60 }}m</div>
                        </div>
                        @if ($day['entries']->isEmpty())
                        <p class="px-4 py-4 text-sm text-gray-500">No time recorded.</p>
                        @else
                        <div class="divide-y divide-gray-100">
                            @foreach ($day['entries'] as $entry)
                            <div class="px-4 py-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <a href="{{ route('tasks.show', $entry->task) }}" class="font-medium text-indigo-700 hover:text-indigo-900">{{ $entry->task?->title ?? 'Task unavailable' }}</a>
                                        <p class="mt-1 text-xs text-gray-500">{{ $entry->task?->project?->name }} · {{ $entry->started_at->format('g:i A') }} – {{ $entry->ended_at?->format('g:i A') ?? 'Running' }}</p>
                                        @if ($entry->notes)<p class="mt-1 text-sm text-gray-600">{{ $entry->notes }}</p>@endif
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="text-sm font-semibold text-gray-900">{{ intdiv((int) $entry->display_minutes, 60) }}h {{ (int) $entry->display_minutes % 60 }}m</span>
                                        @can('delete', $entry)
                                        <form method="POST" action="{{ route('time-entries.destroy', $entry) }}" onsubmit="return confirm('Delete this time entry?');">
                                            @csrf @method('DELETE')
                                            <button class="text-sm font-medium text-red-700 hover:text-red-900">Delete</button>
                                        </form>
                                        @endcan
                                    </div>
                                </div>
                                @can('update', $entry)
                                @if ($entry->ended_at)
                                <details class="mt-3">
                                    <summary class="cursor-pointer text-xs font-medium text-indigo-700">Edit entry</summary>
                                    <form method="POST" action="{{ route('time-entries.update', $entry) }}" class="mt-3 grid grid-cols-1 gap-3 rounded-md bg-gray-50 p-3 sm:grid-cols-2 lg:grid-cols-5">
                                        @csrf @method('PUT')
                                        <div><label for="entry-{{ $entry->id }}-start" class="mb-1 block text-xs font-medium text-gray-600">Start</label><input id="entry-{{ $entry->id }}-start" type="datetime-local" name="started_at" value="{{ $entry->started_at->format('Y-m-d\TH:i') }}" required class="w-full rounded-md border-gray-300 text-xs"></div>
                                        <div><label for="entry-{{ $entry->id }}-end" class="mb-1 block text-xs font-medium text-gray-600">End</label><input id="entry-{{ $entry->id }}-end" type="datetime-local" name="ended_at" value="{{ $entry->ended_at->format('Y-m-d\TH:i') }}" required class="w-full rounded-md border-gray-300 text-xs"></div>
                                        <div><label for="entry-{{ $entry->id }}-break" class="mb-1 block text-xs font-medium text-gray-600">Break minutes</label><input id="entry-{{ $entry->id }}-break" type="number" name="break_minutes" min="0" max="1440" value="{{ $entry->break_minutes }}" required class="w-full rounded-md border-gray-300 text-xs"></div>
                                        <div class="sm:col-span-2"><label for="entry-{{ $entry->id }}-notes" class="mb-1 block text-xs font-medium text-gray-600">Notes</label><input id="entry-{{ $entry->id }}-notes" type="text" name="notes" maxlength="2000" value="{{ $entry->notes }}" class="w-full rounded-md border-gray-300 text-xs"></div>
                                        <div class="sm:col-span-2 lg:col-span-5"><button type="submit" class="rounded-md bg-gray-900 px-3 py-2 text-xs font-semibold text-white hover:bg-gray-700">Save changes</button></div>
                                    </form>
                                </details>
                                @endif
                                @endcan
                            </div>
                            @endforeach
                        </div>
                        @endif
                    </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
</x-app-layout>