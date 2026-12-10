
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-800">
                User Details
            </h2>

            <a href="{{ route('admin.users.index') }}"
                class="text-sm text-indigo-600 hover:text-indigo-800">
                ← Back to Users
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">

            {{-- User Information --}}
            <div class="overflow-hidden rounded-lg bg-white shadow">

                <div class="border-b border-gray-200 px-6 py-5">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">

                        <div>
                            <h3 class="text-xl font-bold text-gray-900">
                                {{ $user->name }}
                            </h3>

                            <p class="mt-1 text-sm text-gray-500">
                                {{ $user->email }}
                            </p>
                        </div>

                        <div>
                            @if ($user->is_active)
                                <span class="rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-700">
                                    Active
                                </span>
                            @else
                                <span class="rounded-full bg-red-100 px-3 py-1 text-sm font-medium text-red-700">
                                    Inactive
                                </span>
                            @endif
                        </div>

                    </div>
                </div>

                {{-- Account Details --}}
                <div class="p-6">

                    <h4 class="mb-5 text-lg font-semibold text-gray-800">
                        Account Information
                    </h4>

                    <dl class="grid grid-cols-1 gap-6 sm:grid-cols-2">

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                User ID
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                #{{ $user->id }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Full Name
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ $user->name }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Email Address
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ $user->email }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Assigned Role
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ $user->getRoleNames()->implode(', ') ?: 'No role assigned' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Department
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ $user->department?->name ?? 'Unassigned' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Email Verification
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ $user->email_verified_at?->format('M d, Y') ?? 'Not verified' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Account Created
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ $user->created_at?->format('M d, Y h:i A') }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Last Updated
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ $user->updated_at?->format('M d, Y h:i A') }}
                            </dd>
                        </div>

                    </dl>

                    {{-- Actions --}}
                    <div class="mt-8 flex flex-wrap items-center gap-3 border-t border-gray-200 pt-6">

                        <a href="{{ route('admin.users.edit', $user) }}"
                            class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                            Edit User
                        </a>

                        <a href="{{ route('admin.users.index') }}"
                            class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Back to Users
                        </a>

                    </div>

                </div>
            </div>

        </div>
    </div>
</x-app-layout>
