<x-app-layout>
    <x-slot name="header">
        <div><h2 class="text-xl font-semibold leading-tight text-gray-800">My Work Dashboard</h2><p class="mt-1 text-sm text-gray-500">Your assigned work, deadlines, reviews and recorded time.</p></div>
    </x-slot>

    <div class="space-y-8 py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach($cards as $card)
                    <x-stat-card :title="$card['title']" :value="$card['value']" :description="$card['description']" :tone="$card['tone'] ?? 'indigo'" />
                @endforeach
            </div>

            <x-dashboards.metrics :metrics="$metrics" />
            <x-dashboards.charts :charts="$charts" />

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-4 text-sm font-semibold text-gray-800">Upcoming deadlines</h3>
                    <div class="divide-y divide-gray-100">
                        @forelse($upcomingTasks as $task)
                            <div class="flex items-center justify-between gap-3 py-3"><div class="min-w-0"><a href="{{ route('tasks.show', $task) }}" class="block truncate text-sm font-medium text-indigo-700 hover:text-indigo-900">{{ $task->title }}</a><p class="text-xs text-gray-500">{{ $task->project?->name }} · {{ str($task->status->value)->headline() }}</p></div><span class="shrink-0 text-xs font-medium text-gray-600">{{ $task->deadline?->format('M j') }}</span></div>
                        @empty
                            <p class="py-4 text-sm text-gray-500">No upcoming deadlines in the next seven days.</p>
                        @endforelse
                    </div>
                </section>

                <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-4 text-sm font-semibold text-gray-800">My project progress</h3>
                    <div class="space-y-4">
                        @forelse($projects as $project)
                            <div><div class="mb-1 flex items-center justify-between gap-3 text-sm"><a href="{{ route('projects.show', $project['id']) }}" class="font-medium text-indigo-700 hover:text-indigo-900">{{ $project['name'] }}</a><span class="text-gray-500">{{ number_format($project['progress'], 1) }}%</span></div><div class="h-2 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full bg-indigo-600" style="width: {{ $project['progress'] }}%"></div></div></div>
                        @empty
                            <p class="text-sm text-gray-500">You are not currently a member of a project.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
@vite('resources/js/analytics.js')
