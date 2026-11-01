<section class="overflow-hidden rounded-lg bg-white shadow-sm ring-1 ring-gray-200">
    <div class="flex flex-col gap-3 border-b border-gray-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h3 class="text-base font-semibold text-gray-900">Project tasks</h3>
            <p class="mt-1 text-sm text-gray-500">Task status, ownership and deadlines for this project.</p>
        </div>
        @can('create', [\App\Models\Task::class, $project])
            <a href="{{ route('tasks.create', ['project_id' => $project->id]) }}" class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Create task</a>
        @endcan
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Task</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Priority</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Assignee</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Deadline</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($tasks as $task)
                    <tr>
                        <td class="px-6 py-4">
                            <a href="{{ route('tasks.show', $task) }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">{{ $task->title }}</a>
                            <p class="mt-1 max-w-md text-xs text-gray-500">{{ \Illuminate\Support\Str::limit($task->description, 90) }}</p>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">{{ \Illuminate\Support\Str::headline($task->status->value) }}</td>
                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">{{ \Illuminate\Support\Str::headline($task->priority->value) }}</td>
                        <td class="px-6 py-4 text-sm text-gray-700">{{ $task->assignees->pluck('name')->join(', ') ?: 'Unassigned' }}</td>
                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">{{ $task->deadline?->format('M d, Y') ?? 'No deadline' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-12 text-center text-sm text-gray-500">No tasks have been created for this project yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($tasks instanceof \Illuminate\Contracts\Pagination\Paginator && $tasks->hasPages())
        <div class="border-t border-gray-200 px-6 py-4">{{ $tasks->links() }}</div>
    @endif
</section>
