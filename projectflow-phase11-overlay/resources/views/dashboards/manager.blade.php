<x-app-layout>
    <x-slot name="header">
        <div><h2 class="text-xl font-semibold leading-tight text-gray-800">Manager Dashboard</h2><p class="mt-1 text-sm text-gray-500">Project delivery, review queues and team workload.</p></div>
    </x-slot>

    <div class="space-y-8 py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
                @foreach($cards as $card)
                    <x-stat-card :title="$card['title']" :value="$card['value']" :description="$card['description']" :tone="$card['tone'] ?? 'indigo'" />
                @endforeach
            </div>

            <div><h3 class="text-lg font-semibold text-gray-900">Delivery performance</h3><p class="text-sm text-gray-500">Measures are scoped to projects you manage; workload is grouped by department, not ranked by individuals.</p></div>
            <x-dashboards.metrics :metrics="$metrics" />
            <x-dashboards.charts :charts="$charts" />

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-4 text-sm font-semibold text-gray-800">My project progress</h3>
                    <div class="space-y-4">
                        @forelse($projects as $project)
                            <div>
                                <div class="mb-1 flex items-center justify-between gap-3 text-sm"><a href="{{ route('projects.show', $project['id']) }}" class="font-medium text-indigo-700 hover:text-indigo-900">{{ $project['name'] }}</a><span class="text-gray-500">{{ number_format($project['progress'], 1) }}%</span></div>
                                <div class="h-2 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full bg-indigo-600" style="width: {{ $project['progress'] }}%"></div></div>
                                <p class="mt-1 text-xs text-gray-500">{{ $project['completed_tasks'] }} of {{ $project['total_tasks'] }} tasks completed · {{ $project['status'] }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">You do not manage any projects yet.</p>
                        @endforelse
                    </div>
                </section>

                <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-4 text-sm font-semibold text-gray-800">Department workload</h3>
                    <div class="overflow-x-auto"><table class="min-w-full text-left text-sm"><thead class="text-xs uppercase text-gray-500"><tr><th class="pb-2">Department</th><th class="pb-2 text-right">Open tasks</th><th class="pb-2 text-right">Overdue</th><th class="pb-2 text-right">Team members</th></tr></thead><tbody class="divide-y divide-gray-100">
                        @forelse($teamWorkload as $row)
                            <tr><td class="py-2 font-medium text-gray-700">{{ $row->department ?? 'Unassigned' }}</td><td class="py-2 text-right">{{ $row->open_tasks }}</td><td class="py-2 text-right {{ $row->overdue_tasks > 0 ? 'font-semibold text-rose-600' : 'text-gray-600' }}">{{ $row->overdue_tasks }}</td><td class="py-2 text-right">{{ $row->team_members }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="py-4 text-gray-500">No assigned team workload yet.</td></tr>
                        @endforelse
                    </tbody></table></div>
                    <p class="mt-3 text-xs text-gray-500">Workload counts distinct open tasks assigned to people in each department. It is not a staff ranking.</p>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
@vite('resources/js/analytics.js')
