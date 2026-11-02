@props([
    'unreadCount' => 0,
    'notifications' => collect(),
])

<div class="relative" x-data="{ notificationsOpen: false }" @click.outside="notificationsOpen = false" @keydown.escape.window="notificationsOpen = false">
    <button
        type="button"
        @click="notificationsOpen = ! notificationsOpen"
        class="relative inline-flex h-10 w-10 items-center justify-center rounded-full text-gray-600 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500"
        aria-label="Notifications"
        aria-haspopup="true"
        :aria-expanded="notificationsOpen.toString()"
    >
        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 0 0-4.5-5.8V5a1.5 1.5 0 0 0-3 0v.2A6 6 0 0 0 6 11v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0v.5a3 3 0 0 1-6 0V17m6 0H9" />
        </svg>
        @if ($unreadCount > 0)
            <span class="absolute -right-0.5 -top-0.5 inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold leading-5 text-white">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div
        x-cloak
        x-show="notificationsOpen"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-1 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-1 scale-95"
        class="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-lg bg-white shadow-xl ring-1 ring-black/10 sm:w-96"
        style="display: none"
    >
        <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
            <div>
                <h3 class="text-sm font-semibold text-gray-900">Notifications</h3>
                <p class="text-xs text-gray-500">{{ $unreadCount }} unread</p>
            </div>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-xs font-medium text-indigo-700 hover:text-indigo-900">Mark all read</button>
                </form>
            @endif
        </div>

        <div class="max-h-96 overflow-y-auto">
            @forelse ($notifications as $notification)
                <div class="border-b border-gray-50 px-4 py-3 hover:bg-gray-50">
                    <a href="{{ data_get($notification->data, 'url', route('notifications.index')) }}" class="block">
                        <p class="text-sm font-semibold text-gray-900">{{ data_get($notification->data, 'title', 'ProjectFlow notification') }}</p>
                        <p class="mt-1 line-clamp-2 text-xs leading-5 text-gray-600">{{ data_get($notification->data, 'message', '') }}</p>
                        <p class="mt-1 text-[11px] text-gray-400">{{ $notification->created_at?->diffForHumans() }}</p>
                    </a>
                    <div class="mt-2 flex justify-end">
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            <button type="submit" class="text-xs font-medium text-indigo-700 hover:text-indigo-900">Mark as read</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="px-4 py-8 text-center">
                    <p class="text-sm font-medium text-gray-800">You're all caught up</p>
                    <p class="mt-1 text-xs text-gray-500">New project and task activity will appear here.</p>
                </div>
            @endforelse
        </div>

        <a href="{{ route('notifications.index') }}" class="block border-t border-gray-100 bg-gray-50 px-4 py-3 text-center text-sm font-medium text-indigo-700 hover:bg-gray-100">
            View all notifications
        </a>
    </div>
</div>
