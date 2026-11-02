<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Projects</h2>
                <p class="mt-1 text-sm text-gray-500">Projects you can access, with progress calculated from completed tasks.</p>
            </div>
            @can('create', \App\Models\Project::class)
                <a href="{{ route('projects.create') }}" class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                    Create project
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
                    {{ session('success') }}
                </div>
            @endif

            <div class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <form method="GET" action="{{ route('projects.index') }}" class="grid grid-cols-1 gap-4 md:grid-cols-3 xl:grid-cols-4">
                    <div class="md:col-span-2">
                        <label for="search" class="mb-1 block text-sm font-medium text-gray-700">Search projects</label>
                        <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Project name or description" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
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
                        <label for="department_id" class="mb-1 block text-sm font-medium text-gray-700">Department</label>
                        <select id="department_id" name="department_id" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All departments</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected(($filters['department_id'] ?? '') == $department->id)>{{ $department->name }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-400">Matches the manager's or any member's department.</p>
                    </div>
                    <div>
                        <label for="employee_id" class="mb-1 block text-sm font-medium text-gray-700">Project member</label>
                        <select id="employee_id" name="employee_id" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All employees</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" @selected(($filters['employee_id'] ?? '') == $employee->id)>{{ $employee->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="start_date_from" class="mb-1 block text-sm font-medium text-gray-700">Project starts from</label>
                        <input id="start_date_from" type="date" name="start_date_from" value="{{ $filters['start_date_from'] ?? '' }}" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label for="start_date_to" class="mb-1 block text-sm font-medium text-gray-700">Project starts to</label>
                        <input id="start_date_to" type="date" name="start_date_to" value="{{ $filters['start_date_to'] ?? '' }}" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="flex items-end gap-2 md:col-span-3 xl:col-span-4">
                        <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">Apply filters</button>
                        <a href="{{ route('projects.index') }}" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Clear</a>
                    </div>
                </form>
            </div>

            <div class="overflow-hidden rounded-lg bg-white shadow-sm ring-1 ring-gray-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Project</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Project manager</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Status</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Progress</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Members</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($projects as $project)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 align-top">
                                        <a href="{{ route('projects.show', $project) }}" class="font-semibold text-indigo-700 hover:text-indigo-900">{{ $project->name }}</a>
                                        <p class="mt-1 max-w-sm text-sm text-gray-500">{{ \Illuminate\Support\Str::limit($project->description ?? 'No description provided.', 100) }}</p>
                                        <p class="mt-1 text-xs text-gray-400">
                                            {{ $project->start_date?->format('M d, Y') ?? 'No start date' }}
                                            <span class="px-1">·</span>
                                            {{ $project->end_date?->format('M d, Y') ?? 'No end date' }}
                                        </p>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">{{ $project->manager?->name ?? 'Unassigned' }}</td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">{{ \Illuminate\Support\Str::headline($project->status->value) }}</span>
                                    </td>
                                    <td class="min-w-44 px-6 py-4">
                                        <div class="flex items-center justify-between text-xs text-gray-600">
                                            <span>{{ number_format($project->progress_percent, 2) }}%</span>
                                            <span>{{ $project->completed_tasks_count }}/{{ $project->tasks_count }} tasks</span>
                                        </div>
                                        <div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-100">
                                            <div class="h-full rounded-full bg-indigo-600" style="width: {{ $project->progress_percent }}%"></div>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">{{ $project->members_count }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                        <a href="{{ route('projects.show', $project) }}" class="font-medium text-indigo-700 hover:text-indigo-900">View</a>
                                        @can('update', $project)
                                            <a href="{{ route('projects.edit', $project) }}" class="ml-3 font-medium text-gray-700 hover:text-gray-900">Edit</a>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center">
                                        <p class="font-medium text-gray-900">No projects found</p>
                                        <p class="mt-1 text-sm text-gray-500">Try changing your filters or create a project.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($projects->hasPages())
                    <div class="border-t border-gray-200 px-6 py-4">{{ $projects->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
