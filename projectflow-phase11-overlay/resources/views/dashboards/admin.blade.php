<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Admin Dashboard</h2>
            <p class="mt-1 text-sm text-gray-500">Organization-wide project and workflow health.</p>
        </div>
    </x-slot>

    <div class="space-y-8 py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
                @foreach($cards as $card)
                    <x-stat-card :title="$card['title']" :value="$card['value']" :description="$card['description']" :tone="$card['tone'] ?? 'indigo'" />
                @endforeach
            </div>

            <div class="space-y-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Workflow analytics</h3>
                    <p class="text-sm text-gray-500">Aggregate measures across active and archived work history; archived tasks are excluded from task totals.</p>
                </div>
                <x-dashboards.charts :charts="$charts" />
                <x-dashboards.metrics :metrics="$metrics" />
            </div>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-4 text-sm font-semibold text-gray-800">Project progress</h3>
                    <div class="space-y-4">
                        @forelse($projects as $project)
                            <div>
                                <div class="mb-1 flex items-center justify-between gap-3 text-sm">
                                    <span class="font-medium text-gray-700">{{ $project['name'] }}</span>
                                    <span class="text-gray-500">{{ number_format($project['progress'], 1) }}% · {{ $project['completed_tasks'] }}/{{ $project['total_tasks'] }}</span>
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full bg-indigo-600" style="width: {{ $project['progress'] }}%"></div></div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">No projects available.</p>
                        @endforelse
                    </div>
                </section>

                <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-4 text-sm font-semibold text-gray-800">Department workload</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead class="text-xs uppercase text-gray-500"><tr><th class="pb-2">Department</th><th class="pb-2 text-right">Open tasks</th><th class="pb-2 text-right">Assigned people</th></tr></thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($departmentWorkload as $row)
                                    <tr><td class="py-2 font-medium text-gray-700">{{ $row->department }}</td><td class="py-2 text-right">{{ $row->open_tasks }}</td><td class="py-2 text-right">{{ $row->assigned_people }}</td></tr>
                                @empty
                                    <tr><td colspan="3" class="py-4 text-gray-500">No assigned open tasks.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="mb-4 flex items-center justify-between"><h3 class="text-sm font-semibold text-gray-800">Recent system activity</h3><a href="{{ route('admin.activity-logs.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">View audit log</a></div>
                <div class="divide-y divide-gray-100">
                    @forelse($recentActivities as $activity)
                        <div class="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:justify-between"><p class="text-sm text-gray-700">{{ $activity->description }}</p><time class="shrink-0 text-xs text-gray-500">{{ $activity->created_at?->format('M j, Y · g:i A') }}</time></div>
                    @empty
                        <p class="py-4 text-sm text-gray-500">No activity recorded yet.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
@vite('resources/js/analytics.js')
