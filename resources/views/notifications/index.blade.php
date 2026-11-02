<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Notifications</h2>
                <p class="mt-1 text-sm text-gray-500">Project, task, review and deadline updates.</p>
            </div>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">Mark all as read</button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-4 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @forelse ($notifications as $notification)
                @php($data = $notification->data ?? [])
                <article class="rounded-lg border bg-white p-5 shadow-sm {{ $notification->read_at ? 'border-gray-200' : 'border-indigo-200 ring-1 ring-indigo-50' }}">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-semibold text-gray-900">{{ data_get($data, 'title', 'ProjectFlow notification') }}</h3>
                                @if (! $notification->read_at)
                                    <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">Unread</span>
                                @endif
                            </div>
                            <p class="mt-2 text-sm leading-6 text-gray-700">{{ data_get($data, 'message', '') }}</p>
                            <p class="mt-2 text-xs text-gray-400">{{ $notification->created_at?->format('M d, Y h:i A') }} · {{ $notification->created_at?->diffForHumans() }}</p>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        @if (filled(data_get($data, 'url')))
                            <a href="{{ data_get($data, 'url') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">Open</a>
                        @endif
                        @if (! $notification->read_at)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button type="submit" class="text-sm font-medium text-gray-600 hover:text-gray-900">Mark as read</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-lg border border-dashed border-gray-300 bg-white px-6 py-12 text-center">
                    <h3 class="font-semibold text-gray-900">No notifications yet</h3>
                    <p class="mt-1 text-sm text-gray-500">Updates about your projects and tasks will appear here.</p>
                </div>
            @endforelse

            @if ($notifications->hasPages())
                <div class="pt-2">{{ $notifications->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
