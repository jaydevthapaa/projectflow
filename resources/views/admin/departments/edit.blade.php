<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Edit Department
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white shadow rounded-lg p-6">

                @if ($errors->any())
                <div class="mb-4 rounded bg-red-100 p-4 text-red-700">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <form method="POST"
                    action="{{ route('admin.departments.update', $department) }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-4">
                        <label for="name" class="block font-medium text-sm text-gray-700">
                            Department Name
                        </label>

                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name', $department->name) }}"
                            required
                            maxlength="255"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div class="mb-4">
                        <label for="description" class="block font-medium text-sm text-gray-700">
                            Description
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            rows="4"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('description', $department->description) }}</textarea>
                    </div>

                    <div class="mb-6">
                        <label for="department_head_id"
                            class="block font-medium text-sm text-gray-700">
                            Department Head
                        </label>

                        <select
                            id="department_head_id"
                            name="department_head_id"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            <option value="">Not assigned</option>

                            @foreach ($users as $user)
                            <option
                                value="{{ $user->id }}"
                                @selected(
                                old('department_head_id', $department->department_head_id) == $user->id
                                )
                                >
                                {{ $user->name }} ({{ $user->email }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-3">
                        <button
                            type="submit"
                            class="text-gray-600 hover:underline">
                            Update Department
                        </button>

                        <a
                            href="{{ route('admin.departments.index') }}"
                            class="text-gray-600 hover:underline">
                            Cancel
                        </a>
                    </div>
                </form>

            </div>
        </div>
    </div>
</x-app-layout>