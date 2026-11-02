<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Activity & Audit Logs</h2>
            <p class="mt-1 text-sm text-gray-500">Append-only history of important ProjectFlow actions.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <form method="GET" action="{{ route('admin.activity-logs.index') }}" class="grid grid-cols-1 gap-4 md:grid-cols-5">
                    <div>
                        <label for="user_id" class="mb-1 block text-sm font-medium text-gray-700">User</label>
                        <select id="user_id" name="user_id" class="block w-full rounded-md border-gray-300 text-sm">
                            <option value="">All users</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected(($filters['user_id'] ?? '') == $user->id)>{{ $user->name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="entity_type" class="mb-1 block text-sm font-medium text-gray-700">Entity type</label>
                        <select id="entity_type" name="entity_type" class="block w-full rounded-md border-gray-300 text-sm">
                            <option value="">All entities</option>
                            @foreach ($entityTypes as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['entity_type'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="action" class="mb-1 block text-sm font-medium text-gray-700">Action</label>
                        <select id="action" name="action" class="block w-full rounded-md border-gray-300 text-sm">
                            <option value="">All actions</option>
                            @foreach ($actions as $action)
                                <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="from_date" class="mb-1 block text-sm font-medium text-gray-700">From</label>
                        <input id="from_date" name="from_date" type="date" value="{{ $filters['from_date'] ?? '' }}" class="block w-full rounded-md border-gray-300 text-sm">
                    </div>
                    <div>
                        <label for="to_date" class="mb-1 block text-sm font-medium text-gray-700">To</label>
                        <input id="to_date" name="to_date" type="date" value="{{ $filters['to_date'] ?? '' }}" class="block w-full rounded-md border-gray-300 text-sm">
                    </div>
                    <div class="flex gap-2 md:col-span-5">
                        <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">Apply filters</button>
                        <a href="{{ route('admin.activity-logs.index') }}" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Clear</a>
                    </div>
                </form>
            </section>

            <section class="overflow-hidden rounded-lg bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-200 px-5 py-4">
                    <p class="text-sm text-gray-600">{{ $logs->total() }} audit events</p>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse ($logs as $log)
                        <article class="px-5 py-4">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <p class="font-medium text-gray-900">{{ $log->description }}</p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ $log->properties['actor_email'] ?? $log->user?->email ?? 'System event' }}
                                        · {{ $log->properties['entity_label'] ?? (class_basename((string) $log->subject_type).' #'.$log->subject_id) }}
                                    </p>
                                </div>
                                <div class="shrink-0 text-left sm:text-right">
                                    <span class="inline-flex rounded-full bg-indigo-50 px-2 py-1 text-xs font-medium text-indigo-700">{{ $log->action }}</span>
                                    <time class="mt-1 block text-xs text-gray-500" datetime="{{ $log->created_at?->toAtomString() }}">{{ $log->created_at?->format('M d, Y g:i:s A') }}</time>
                                </div>
                            </div>
                            @if (! empty($log->properties['before']) || ! empty($log->properties['after']))
                                <details class="mt-3 text-xs text-gray-600">
                                    <summary class="cursor-pointer font-medium">View recorded changes</summary>
                                    <div class="mt-2 grid gap-3 md:grid-cols-2">
                                        @if (! empty($log->properties['before']))
                                            <div>
                                                <p class="mb-1 font-semibold">Before</p>
                                                <pre class="overflow-x-auto rounded bg-gray-50 p-3">{{ json_encode($log->properties['before'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                            </div>
                                        @endif
                                        @if (! empty($log->properties['after']))
                                            <div>
                                                <p class="mb-1 font-semibold">After</p>
                                                <pre class="overflow-x-auto rounded bg-gray-50 p-3">{{ json_encode($log->properties['after'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                            </div>
                                        @endif
                                    </div>
                                </details>
                            @endif
                        </article>
                    @empty
                        <p class="px-5 py-10 text-center text-sm text-gray-500">No activity records match these filters.</p>
                    @endforelse
                </div>
                @if ($logs->hasPages())
                    <div class="border-t border-gray-200 px-5 py-4">{{ $logs->links() }}</div>
                @endif
            </section>
            <p class="text-xs text-gray-500">Audit records are append-only. This page intentionally has no edit or delete actions.</p>
        </div>
    </div>
</x-app-layout>
