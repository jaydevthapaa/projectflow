<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Project report</h2>
                <p class="mt-1 text-sm text-gray-500">Project delivery, completed work, pending tasks and overdue workload.</p>
            </div>
            <a href="{{ route('reports.index') }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">All reports</a>
        </div>
    </x-slot>

    <div class="space-y-6 py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('reports.partials.filters')
            @include('reports.partials.charts')

            <section class="overflow-hidden rounded-lg bg-white shadow-sm ring-1 ring-gray-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                @foreach (['Project', 'Status', 'Manager', 'Total tasks', 'Completed', 'Pending', 'Overdue', 'Avg. completion'] as $heading)
                                    <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $heading }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($rows as $row)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-4 text-sm font-medium text-gray-900">{{ $row->project_name }}</td>
                                    <td class="px-5 py-4 text-sm text-gray-600">{{ str($row->project_status)->replace('_', ' ')->title() }}</td>
                                    <td class="px-5 py-4 text-sm text-gray-600">{{ $row->manager_name ?? '—' }}</td>
                                    <td class="px-5 py-4 text-sm text-gray-700">{{ $row->total_tasks }}</td>
                                    <td class="px-5 py-4 text-sm text-green-700">{{ $row->completed_tasks }}</td>
                                    <td class="px-5 py-4 text-sm text-gray-700">{{ $row->pending_tasks }}</td>
                                    <td class="px-5 py-4 text-sm {{ $row->overdue_tasks ? 'font-semibold text-red-600' : 'text-gray-700' }}">{{ $row->overdue_tasks }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">{{ $row->average_completion_hours === null ? '—' : number_format((float) $row->average_completion_hours, 2).' h' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-5 py-10 text-center text-sm text-gray-500">No projects match these filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($rows->hasPages())
                    <div class="border-t border-gray-100 p-4">{{ $rows->links() }}</div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
