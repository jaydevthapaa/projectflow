<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <section class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200 lg:col-span-2">
        <h3 class="text-base font-semibold text-gray-900">Project overview</h3>
        <p class="mt-3 whitespace-pre-line text-sm leading-6 text-gray-600">{{ $project->description ?: 'No description has been provided for this project.' }}</p>
    </section>

    <section class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
        <h3 class="text-base font-semibold text-gray-900">Project information</h3>
        <dl class="mt-4 space-y-4">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Project manager</dt>
                <dd class="mt-1 text-sm text-gray-900">{{ $project->manager?->name ?? 'Unassigned' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Start date</dt>
                <dd class="mt-1 text-sm text-gray-900">{{ $project->start_date?->format('F j, Y') ?? 'Not set' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">End date</dt>
                <dd class="mt-1 text-sm text-gray-900">{{ $project->end_date?->format('F j, Y') ?? 'Not set' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Project members</dt>
                <dd class="mt-1 text-sm text-gray-900">{{ $project->members->count() }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Tasks</dt>
                <dd class="mt-1 text-sm text-gray-900">{{ $project->completed_tasks_count }} completed of {{ $project->tasks_count }}</dd>
            </div>
        </dl>
    </section>
</div>
