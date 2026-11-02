<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Tasks</h2>
                <p class="mt-1 text-sm text-gray-500">Search and manage tasks across projects you can access.</p>
            </div>
            @if (auth()->user()->hasAnyRole(['Super Admin', 'Manager']) && auth()->user()->can('create tasks'))
                <a href="{{ route('tasks.create') }}" class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">Create task</a>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('success') }}</div>
            @endif

            <section class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <form method="GET" action="{{ route('tasks.index') }}" class="grid grid-cols-1 gap-4 md:grid-cols-3 xl:grid-cols-4">
                    <div class="md:col-span-2">
                        <label for="search" class="mb-1 block text-sm font-medium text-gray-700">Search tasks</label>
                        <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" type="search" placeholder="Task title or description" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label for="project_id" class="mb-1 block text-sm font-medium text-gray-700">Project</label>
                        <select id="project_id" name="project_id" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All accessible projects</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected(($filters['project_id'] ?? '') == $project->id)>{{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="department_id" class="mb-1 block text-sm font-medium text-gray-700">Assignee department</label>
                        <select id="department_id" name="department_id" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All departments</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected(($filters['department_id'] ?? '') == $department->id)>{{ $department->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="employee_id" class="mb-1 block text-sm font-medium text-gray-700">Assigned employee</label>
                        <select id="employee_id" name="employee_id" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All employees</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" @selected(($filters['employee_id'] ?? '') == $employee->id)>{{ $employee->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="status" class="mb-1 block text-sm font-medium text-gray-700">Status</label>
                        <select id="status" name="status" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All statuses</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ \Illuminate\Support\Str::headline($status->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="priority" class="mb-1 block text-sm font-medium text-gray-700">Priority</label>
                        <select id="priority" name="priority" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All priorities</option>
                            @foreach ($priorities as $priority)
                                <option value="{{ $priority->value }}" @selected(($filters['priority'] ?? '') === $priority->value)>{{ \Illuminate\Support\Str::headline($priority->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="deadline" class="mb-1 block text-sm font-medium text-gray-700">Deadline on</label>
                        <input id="deadline" type="date" name="deadline" value="{{ $filters['deadline'] ?? '' }}" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label for="deadline_from" class="mb-1 block text-sm font-medium text-gray-700">Deadline from</label>
                        <input id="deadline_from" type="date" name="deadline_from" value="{{ $filters['deadline_from'] ?? '' }}" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label for="deadline_to" class="mb-1 block text-sm font-medium text-gray-700">Deadline to</label>
                        <input id="deadline_to" type="date" name="deadline_to" value="{{ $filters['deadline_to'] ?? '' }}" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="flex items-center gap-2 pt-6">
                        <input id="overdue" name="overdue" type="checkbox" value="1" @checked(filter_var($filters['overdue'] ?? false, FILTER_VALIDATE_BOOLEAN)) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        <label for="overdue" class="text-sm font-medium text-gray-700">Overdue only</label>
                    </div>
                    <div class="flex items-end gap-2 md:col-span-3 xl:col-span-4">
                        <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">Apply filters</button>
                        <a href="{{ route('tasks.index') }}" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Clear</a>
                    </div>
                </form>
            </section>

            <section class="overflow-hidden rounded-lg bg-white shadow-sm ring-1 ring-gray-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Task</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Project</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Assignee</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Priority</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Deadline</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Hours</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($tasks as $task)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4">
                                        <a href="{{ route('tasks.show', $task) }}" class="font-medium text-indigo-700 hover:text-indigo-900">{{ $task->title }}</a>
                                        <p class="mt-1 text-xs text-gray-500">Created {{ $task->created_at?->format('M d, Y') }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-700"><a class="hover:text-indigo-700" href="{{ route('projects.show', $task->project) }}">{{ $task->project->name }}</a></td>
                                    <td class="px-6 py-4 text-sm text-gray-700">{{ $task->assignees->pluck('name')->join(', ') ?: 'Unassigned' }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">{{ \Illuminate\Support\Str::headline($task->status->value) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">{{ \Illuminate\Support\Str::headline($task->priority->value) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">{{ $task->deadline?->format('M d, Y') ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-gray-700">{{ number_format($task->actual_hours, 2) }} / {{ $task->estimated_hours ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                        <div class="flex items-center justify-end gap-3">
                                            @can('view', $task)
                                                <a href="{{ route('tasks.show', $task) }}" class="font-medium text-gray-600 hover:text-gray-900">View</a>
                                            @endcan

                                            @can('update', $task)
                                                <a href="{{ route('tasks.edit', $task) }}" class="font-medium text-indigo-600 hover:text-indigo-900">Edit</a>
                                            @endcan

                                            @can('delete', $task)
                                                <form method="POST" action="{{ route('tasks.destroy', $task) }}" onsubmit="return confirm('Archive this task? Its audit history will be retained.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="font-medium text-red-600 hover:text-red-800">Archive</button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-6 py-12 text-center text-sm text-gray-500">No tasks match the selected filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($tasks->hasPages())
                    <div class="border-t border-gray-200 px-6 py-4">{{ $tasks->links() }}</div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
