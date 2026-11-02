<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ $project->name }}</h2>
                    <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">{{ \Illuminate\Support\Str::headline($project->status->value) }}</span>
                </div>
                <p class="mt-1 text-sm text-gray-500">Managed by {{ $project->manager?->name ?? 'Unassigned' }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @can('viewTimeEntries', $project)
                    <a href="{{ route('projects.time-entries.index', $project) }}" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Time entries</a>
                @endcan
                @can('update', $project)
                    <a href="{{ route('projects.edit', $project) }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Edit project</a>
                @endcan
                @can('delete', $project)
                    <form method="POST" action="{{ route('projects.destroy', $project) }}" onsubmit="return confirm('Archive this project? Its data will be retained.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-md border border-red-300 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Archive</button>
                    </form>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('success') }}</div>
            @endif

            <div class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Overall progress</p>
                        <p class="mt-1 text-3xl font-semibold tracking-tight text-gray-900">{{ number_format($project->progress_percent, 2) }}%</p>
                    </div>
                    <div class="w-full sm:max-w-md">
                        <div class="flex justify-between text-xs text-gray-500">
                            <span>{{ $project->completed_tasks_count }} completed</span>
                            <span>{{ $project->tasks_count }} total tasks</span>
                        </div>
                        <div class="mt-2 h-3 overflow-hidden rounded-full bg-gray-100">
                            <div class="h-full rounded-full bg-indigo-600" style="width: {{ $project->progress_percent }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="border-b border-gray-200">
                <nav class="-mb-px flex gap-6 overflow-x-auto" aria-label="Project sections">
                    @foreach (['overview' => 'Overview', 'members' => 'Members', 'tasks' => 'Tasks', 'files' => 'Files'] as $key => $label)
                        <a href="{{ route('projects.show', ['project' => $project, 'tab' => $key]) }}"
                           @class([
                               'whitespace-nowrap border-b-2 px-1 pb-3 text-sm font-medium',
                               'border-indigo-600 text-indigo-700' => $tab === $key,
                               'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' => $tab !== $key,
                           ])
                           @if ($tab === $key) aria-current="page" @endif>
                            {{ $label }}
                            @if ($key === 'members') <span class="ml-1 text-xs text-gray-400">{{ $project->members->count() }}</span> @endif
                            @if ($key === 'tasks') <span class="ml-1 text-xs text-gray-400">{{ $project->tasks_count }}</span> @endif
                            @if ($key === 'files') <span class="ml-1 text-xs text-gray-400">{{ $project->attachments->count() }}</span> @endif
                        </a>
                    @endforeach
                </nav>
            </div>

            @if ($tab === 'overview')
                @include('projects.partials.overview-tab')
            @elseif ($tab === 'members')
                @include('projects.partials.members-tab')
            @elseif ($tab === 'tasks')
                @include('projects.partials.tasks-tab')
            @elseif ($tab === 'files')
                @include('projects.partials.files-tab')
            @endif
        </div>
    </div>
</x-app-layout>
