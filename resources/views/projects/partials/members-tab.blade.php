<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <section class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200 lg:col-span-2">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-semibold text-gray-900">Project members</h3>
                <p class="mt-1 text-sm text-gray-500">Employees who have access to this project.</p>
            </div>
            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700">{{ $project->members->count() }} members</span>
        </div>

        <div class="mt-5 divide-y divide-gray-100">
            @forelse ($project->members as $member)
                <div class="flex items-center justify-between gap-3 py-3">
                    <div>
                        <p class="text-sm font-medium text-gray-900">{{ $member->name }}</p>
                        <p class="text-xs text-gray-500">{{ $member->email }}{{ $member->department ? ' · '.$member->department->name : '' }}</p>
                    </div>
                    <span class="text-xs text-gray-500">Employee</span>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-gray-500">No employees have been added to this project yet.</p>
            @endforelse
        </div>
    </section>

    @if ($canManageMembers)
        <section class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
            <h3 class="text-base font-semibold text-gray-900">Manage members</h3>
            <p class="mt-1 text-sm text-gray-500">Select the employees who should belong to this project. Unchecking a current member removes their membership.</p>

            <form method="POST" action="{{ route('projects.members.update', $project) }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <div class="max-h-96 space-y-2 overflow-y-auto rounded-md border border-gray-200 p-3">
                    @forelse ($employees as $employee)
                        <label class="flex items-start gap-3 rounded px-2 py-2 hover:bg-gray-50">
                            <input type="checkbox" name="members[]" value="{{ $employee->id }}" @checked($project->members->contains('id', $employee->id)) class="mt-0.5 rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-gray-800">{{ $employee->name }}</span>
                                <span class="block break-all text-xs text-gray-500">{{ $employee->email }}</span>
                            </span>
                        </label>
                    @empty
                        <p class="text-sm text-gray-500">No active employees available.</p>
                    @endforelse
                </div>
                @error('members') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                <button type="submit" class="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Save membership</button>
            </form>
        </section>
    @endif
</div>
