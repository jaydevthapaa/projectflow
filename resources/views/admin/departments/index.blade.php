<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Department Management
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @if (session('success'))
            <div class="mb-4 rounded bg-green-100 p-4 text-green-800">
                {{ session('success') }}
            </div>
            @endif

            <div class="mb-6 flex justify-between items-center">
                <p class="text-gray-600">
                    Manage departments, heads, and members.
                </p>

                <a href="{{ route('admin.departments.create') }}"
                    class="rounded bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700">
                    Create Department
                </a>
            </div>

            <div class="overflow-x-auto rounded bg-white shadow">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left">Department</th>
                            <th class="px-6 py-3 text-left">Department Head</th>
                            <th class="px-6 py-3 text-left">Members</th>
                            <th class="px-6 py-3 text-left">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200">
                        @forelse ($departments as $department)
                        <tr>
                            <td class="px-6 py-4">
                                {{ $department->name }}
                            </td>

                            <td class="px-6 py-4">
                                {{ $department->departmentHead?->name ?? 'Not assigned' }}
                            </td>

                            <td class="px-6 py-4">
                                {{ $department->members_count }}
                            </td>

                            <td class="px-6 py-4">
                                <a class="text-indigo-600"
                                    href="{{ route('admin.departments.show', $department) }}">
                                    View
                                </a>

                                <a class="ml-3 text-blue-600"
                                    href="{{ route('admin.departments.edit', $department) }}">
                                    Edit
                                </a>

                                <form class="inline ml-3"
                                    method="POST"
                                    action="{{ route('admin.departments.destroy', $department) }}"
                                    onsubmit="return confirm('Delete this department? Its members will become unassigned if the foreign key is configured with nullOnDelete.');">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="text-red-600">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-6 py-8 text-center text-gray-500">
                                No departments found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-6">
                {{ $departments->links() }}
            </div>
        </div>
    </div>
</x-app-layout>