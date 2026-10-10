<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Department Details
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @if (session('success'))
            <div class="mb-4 rounded bg-green-100 p-4 text-green-800">
                {{ session('success') }}
            </div>
            @endif

            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h3 class="text-2xl font-bold text-gray-900">
                        {{ $department->name }}
                    </h3>

                    <p class="mt-1 text-gray-600">
                        {{ $department->description ?: 'No description provided.' }}
                    </p>
                </div>

                <a
                    href="{{ route('admin.departments.edit', $department) }}"
                    class="rounded bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700">
                    Edit Department
                </a>
            </div>

            <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="rounded-lg bg-white p-6 shadow">
                    <p class="text-sm text-gray-500">Department Head</p>

                    <p class="mt-2 text-lg font-semibold text-gray-900">
                        {{ $department->departmentHead?->name ?? 'Not assigned' }}
                    </p>

                    @if ($department->departmentHead)
                    <p class="text-sm text-gray-600">
                        {{ $department->departmentHead->email }}
                    </p>
                    @endif
                </div>

                <div class="rounded-lg bg-white p-6 shadow">
                    <p class="text-sm text-gray-500">Total Members</p>

                    <p class="mt-2 text-3xl font-bold text-indigo-600">
                        {{ $department->members->count() }}
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto rounded-lg bg-white shadow">
                <div class="border-b px-6 py-4">
                    <h4 class="text-lg font-semibold text-gray-900">
                        Department Members
                    </h4>
                </div>

                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-sm font-medium text-gray-500">
                                Name
                            </th>

                            <th class="px-6 py-3 text-left text-sm font-medium text-gray-500">
                                Email
                            </th>

                            <th class="px-6 py-3 text-left text-sm font-medium text-gray-500">
                                Status
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200">
                        @forelse ($department->members as $member)
                        <tr>
                            <td class="px-6 py-4">
                                {{ $member->name }}
                            </td>

                            <td class="px-6 py-4">
                                {{ $member->email }}
                            </td>

                            <td class="px-6 py-4">
                                @if ($member->is_active)
                                <span class="rounded bg-green-100 px-2 py-1 text-sm text-green-800">
                                    Active
                                </span>
                                @else
                                <span class="rounded bg-red-100 px-2 py-1 text-sm text-red-800">
                                    Inactive
                                </span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="px-6 py-8 text-center text-gray-500">
                                No members assigned to this department.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-6">
                <a
                    href="{{ route('admin.departments.index') }}"
                    class="text-indigo-600 hover:underline">
                    &larr; Back to Departments
                </a>
            </div>

        </div>
    </div>
</x-app-layout>