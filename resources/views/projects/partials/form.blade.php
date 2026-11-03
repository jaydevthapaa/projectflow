<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="name" class="mb-1 block text-sm font-medium text-gray-700">Project name <span class="text-red-600">*</span></label>
        <input id="name" name="name" type="text" required maxlength="255" value="{{ old('name', $project->name) }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="description" class="mb-1 block text-sm font-medium text-gray-700">Description</label>
        <textarea id="description" name="description" rows="4" maxlength="5000" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description', $project->description) }}</textarea>
        @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="manager_id" class="mb-1 block text-sm font-medium text-gray-700">Project manager <span class="text-red-600">*</span></label>
        @if (auth()->user()->hasRole('Super Admin'))
            <select id="manager_id" name="manager_id" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">Select a manager</option>
                @foreach ($managers as $manager)
                    <option value="{{ $manager->id }}" @selected((string) old('manager_id', $project->manager_id) === (string) $manager->id)>{{ $manager->name }} ({{ $manager->email }})</option>
                @endforeach
            </select>
        @else
            <div class="rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700">{{ auth()->user()->name }} — you will be assigned as the project manager.</div>
        @endif
        @error('manager_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="start_date" class="mb-1 block text-sm font-medium text-gray-700">Start date</label>
        <input id="start_date" name="start_date" type="date" value="{{ old('start_date', $project->start_date?->format('Y-m-d')) }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        @error('start_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="end_date" class="mb-1 block text-sm font-medium text-gray-700">End date</label>
        <input id="end_date" name="end_date" type="date" value="{{ old('end_date', $project->end_date?->format('Y-m-d')) }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        @error('end_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="status" class="mb-1 block text-sm font-medium text-gray-700">Status <span class="text-red-600">*</span></label>
        <select id="status" name="status" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @foreach (\App\Enums\ProjectStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(old('status', $project->status?->value ?? \App\Enums\ProjectStatus::Planning->value) === $status->value)>
                    {{ \Illuminate\Support\Str::headline($status->value) }}
                </option>
            @endforeach
        </select>
        @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    @unless ($isEdit)
        <div class="sm:col-span-2">
            <div class="mb-2">
                <h3 class="text-sm font-semibold text-gray-900">Initial project members</h3>
                <p class="mt-1 text-xs text-gray-500">Select active employees who should be members of this project. You can change membership later from the Members tab.</p>
            </div>
            <div class="max-h-64 space-y-2 overflow-y-auto rounded-md border border-gray-200 p-3">
                @forelse ($employees as $employee)
                    <label class="flex items-center gap-3 rounded px-2 py-1.5 hover:bg-gray-50">
                        <input type="checkbox" name="members[]" value="{{ $employee->id }}" @checked(collect(old('members', []))->map(fn ($id) => (string) $id)->contains((string) $employee->id)) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        <span class="text-sm text-gray-700">{{ $employee->name }} <span class="text-gray-400">· {{ $employee->email }}</span></span>
                    </label>
                @empty
                    <p class="text-sm text-gray-500">There are no active employees available to add.</p>
                @endforelse
            </div>
            @error('members') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    @endunless
</div>
