<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            User Management
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @if (session('success'))
            <div class="mb-4 rounded bg-green-100 p-4 text-green-800">
                {{ session('success') }}
            </div>
            @endif

            @if (session('error'))
            <div class="mb-4 rounded bg-red-100 p-4 text-red-800">
                {{ session('error') }}
            </div>
            @endif

            @if ($errors->any())
            <div class="mb-4 rounded bg-red-100 p-4 text-red-800">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-gray-600">
                    Manage users, roles, departments, and account status.
                </p>

                <a href="{{ route('admin.users.create') }}"
                    class="rounded bg-indigo-600 px-4 py-2 text-center text-white hover:bg-indigo-700">
                    Create User
                </a>
            </div>

            <form method="GET"
                action="{{ route('admin.users.index') }}"
                class="mb-6 flex gap-2">

                <label for="user-search" class="sr-only">Search users by name or email</label>
                <input
                    id="user-search"
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search by name or email..."
                    class="w-full max-w-md rounded border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">

                <button
                    type="submit"
                    class="rounded bg-gray-800 px-4 py-2 text-white hover:bg-gray-700">
                    Search
                </button>

                @if (request('search'))
                <a href="{{ route('admin.users.index') }}"
                    class="rounded border px-4 py-2 text-gray-700 hover:bg-gray-100">
                    Clear
                </a>
                @endif
            </form>

            <div class="overflow-x-auto rounded bg-white shadow">

                @if (request()->query('status') === 'active')
                <div class="mb-4 rounded-md bg-green-50 px-4 py-3 text-sm font-medium text-green-800"
                    role="status">
                    Active users
                </div>
                @elseif (request()->query('status') === 'inactive')
                <div class="mb-4 rounded-md bg-gray-100 px-4 py-3 text-sm font-medium text-gray-700"
                    role="status">
                    Inactive users
                </div>
                @endif

                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left">Name</th>
                            <th class="px-6 py-3 text-left">Email</th>
                            <th class="px-6 py-3 text-left">Role</th>
                            <th class="px-6 py-3 text-left">Department</th>
                            <th class="px-6 py-3 text-left">Status</th>
                            <th class="px-6 py-3 text-left">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200">
                        @forelse ($users as $user)
                        <tr>
                            <td class="px-6 py-4">
                                {{ $user->name }}
                            </td>

                            <td class="px-6 py-4">
                                {{ $user->email }}
                            </td>

                            <td class="px-6 py-4">
                                {{ $user->roles->pluck('name')->join(', ') ?: 'No role' }}
                            </td>

                            <td class="px-6 py-4">
                                {{ $user->department?->name ?? 'Unassigned' }}
                            </td>

                            <td class="px-6 py-4">
                                @if ($user->is_active)
                                <span class="rounded bg-green-100 px-2 py-1 text-sm text-green-800">
                                    Active
                                </span>
                                @else
                                <span class="rounded bg-red-100 px-2 py-1 text-sm text-red-800">
                                    Inactive
                                </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-6 py-4">
                                <a href="{{ route('admin.users.show', $user) }}"
                                    class="text-indigo-600 hover:underline">
                                    View
                                </a>

                                <a href="{{ route('admin.users.edit', $user) }}"
                                    class="ml-3 text-blue-600 hover:underline">
                                    Edit
                                </a>

                                @if ($user->id !== auth()->id())
                                <form
                                    class="ml-3 inline"
                                    method="POST"
                                    action="{{ route('admin.users.destroy', $user) }}"
                                    onsubmit="return confirm('Are you sure you want to delete this user?');">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                        class="text-red-600 hover:underline">
                                        Delete
                                    </button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6"
                                class="px-6 py-8 text-center text-gray-500">
                                No users found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-6">
                {{ $users->links() }}
            </div>
        </div>
    </div>
</x-app-layout>