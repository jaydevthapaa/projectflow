<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-gray-500"><a href="{{ route('projects.show', $project) }}" class="hover:text-indigo-700">{{ $project->name }}</a></p>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Project time entries</h2>
            </div>
            <a href="{{ route('projects.show', $project) }}" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Back to project</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <p class="text-sm text-gray-500">Finalized time recorded for this project</p>
                <p class="mt-1 text-3xl font-semibold text-gray-900">{{ number_format($totalMinutes / 60, 2) }} hours</p>
            </section>
            <section class="overflow-hidden rounded-lg bg-white shadow-sm ring-1 ring-gray-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50"><tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Employee</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Task</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Start</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">End</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">Break</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">Working time</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Notes</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($entries as $entry)
                                <tr>
                                    <td class="px-5 py-4 text-sm text-gray-700">{{ $entry->user?->name ?? 'Former user' }}</td>
                                    <td class="px-5 py-4 text-sm"><a href="{{ route('tasks.show', $entry->task) }}" class="font-medium text-indigo-700 hover:text-indigo-900">{{ $entry->task?->title }}</a></td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">{{ $entry->started_at->format('M d, Y g:i A') }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">{{ $entry->ended_at?->format('M d, Y g:i A') ?? 'Running' }}</td>
                                    <td class="px-5 py-4 text-right text-sm text-gray-700">{{ $entry->break_minutes }}m</td>
                                    <td class="px-5 py-4 text-right text-sm font-medium text-gray-900">{{ $entry->total_minutes === null ? 'Running' : number_format($entry->total_minutes / 60, 2).' h' }}</td>
                                    <td class="max-w-xs px-5 py-4 text-sm text-gray-600">{{ $entry->notes ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-5 py-10 text-center text-sm text-gray-500">No time entries have been recorded for this project.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-100 px-5 py-3">{{ $entries->links() }}</div>
            </section>
        </div>
    </div>
</x-app-layout>
