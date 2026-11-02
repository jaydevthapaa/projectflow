<x-app-layout>
    <x-slot name="header">
        <div><h2 class="text-xl font-semibold leading-tight text-gray-800">Project Analytics</h2><p class="mt-1 text-sm text-gray-500">Read-only, organization-wide project and workflow analytics.</p></div>
    </x-slot>

    <div class="space-y-8 py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-stat-card title="Completed tasks" :value="$metrics['completed_tasks']" description="Tasks approved and completed" tone="success" />
                <x-stat-card title="Overdue tasks" :value="$metrics['overdue_tasks']" description="Open tasks past deadline" tone="danger" />
                <x-stat-card title="Completion rate" :value="number_format($metrics['completion_rate'], 1).'%'" description="Completed / total tasks" tone="indigo" />
                <x-stat-card title="Reopened tasks" :value="$metrics['reopened_tasks']" description="Returned from review for changes" tone="warning" />
            </div>
            <x-dashboards.metrics :metrics="$metrics" />
            <x-dashboards.charts :charts="$charts" />

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"><h3 class="mb-4 text-sm font-semibold text-gray-800">Project progress</h3><div class="space-y-4">
                    @forelse($projects as $project)
                        <div><div class="mb-1 flex items-center justify-between gap-3 text-sm"><span class="font-medium text-gray-700">{{ $project['name'] }}</span><span class="text-gray-500">{{ number_format($project['progress'], 1) }}%</span></div><div class="h-2 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full bg-indigo-600" style="width: {{ $project['progress'] }}%"></div></div></div>
                    @empty
                        <p class="text-sm text-gray-500">No project data available.</p>
                    @endforelse
                </div></section>
                <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"><h3 class="mb-4 text-sm font-semibold text-gray-800">Department workload</h3><div class="overflow-x-auto"><table class="min-w-full text-left text-sm"><thead class="text-xs uppercase text-gray-500"><tr><th class="pb-2">Department</th><th class="pb-2 text-right">Open tasks</th><th class="pb-2 text-right">Assigned people</th></tr></thead><tbody class="divide-y divide-gray-100">
                    @forelse($departmentWorkload as $row)
                        <tr><td class="py-2 font-medium text-gray-700">{{ $row->department }}</td><td class="py-2 text-right">{{ $row->open_tasks }}</td><td class="py-2 text-right">{{ $row->assigned_people }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="py-4 text-gray-500">No department workload available.</td></tr>
                    @endforelse
                </tbody></table></div></section>
            </div>
            <p class="text-xs text-gray-500">This dashboard shows aggregate project and workflow information only. It does not rank or score individual employees.</p>
        </div>
    </div>
</x-app-layout>
@vite('resources/js/analytics.js')
