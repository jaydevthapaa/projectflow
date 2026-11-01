<div class="space-y-5">
    @if ($mode === 'create')
        <div>
            <label for="project_id" class="mb-1 block text-sm font-medium text-gray-700">Project <span class="text-red-600">*</span></label>
            <select id="project_id" name="project_id" required class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach ($projects as $projectOption)
                    <option value="{{ $projectOption->id }}" @selected(old('project_id', $task->project_id) == $projectOption->id)>{{ $projectOption->name }}</option>
                @endforeach
            </select>
            @error('project_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    @else
        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Project</label>
            <div class="rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700">{{ $task->project->name }}</div>
            <p class="mt-1 text-xs text-gray-500">Tasks cannot be moved to another project after creation.</p>
        </div>
    @endif

    <div>
        <label for="title" class="mb-1 block text-sm font-medium text-gray-700">Title <span class="text-red-600">*</span></label>
        <input id="title" name="title" type="text" maxlength="255" required value="{{ old('title', $task->title) }}" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="description" class="mb-1 block text-sm font-medium text-gray-700">Description</label>
        <textarea id="description" name="description" rows="5" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description', $task->description) }}</textarea>
        @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <label for="assigned_employee_id" class="mb-1 block text-sm font-medium text-gray-700">Assigned employee</label>
            <select id="assigned_employee_id" name="assigned_employee_id" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">Unassigned</option>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}"
                            data-projects="{{ $employee->projects->pluck('id')->implode(',') }}"
                            @selected(old('assigned_employee_id', $task->assignees->first()?->id) == $employee->id)>
                        {{ $employee->name }} ({{ $employee->email }}){{ $employee->is_active ? '' : ' — inactive current assignee' }}
                    </option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-gray-500">Only active Employees who belong to the selected project can be assigned.</p>
            @error('assigned_employee_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="priority" class="mb-1 block text-sm font-medium text-gray-700">Priority <span class="text-red-600">*</span></label>
            <select id="priority" name="priority" required class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach (\App\Enums\TaskPriority::cases() as $priority)
                    <option value="{{ $priority->value }}" @selected(old('priority', $task->priority?->value ?? 'medium') === $priority->value)>{{ \Illuminate\Support\Str::headline($priority->value) }}</option>
                @endforeach
            </select>
            @error('priority') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="deadline" class="mb-1 block text-sm font-medium text-gray-700">Deadline</label>
            <input id="deadline" name="deadline" type="date" value="{{ old('deadline', $task->deadline?->format('Y-m-d')) }}" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @error('deadline') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="estimated_hours" class="mb-1 block text-sm font-medium text-gray-700">Estimated hours</label>
            <input id="estimated_hours" name="estimated_hours" type="number" min="0" max="999999.99" step="0.01" value="{{ old('estimated_hours', $task->estimated_hours) }}" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @error('estimated_hours') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    @if ($mode === 'edit')
        <div class="grid grid-cols-1 gap-5 rounded-md bg-gray-50 p-4 sm:grid-cols-3">
            <div><p class="text-xs text-gray-500">Current status</p><p class="mt-1 text-sm font-medium text-gray-900">{{ \Illuminate\Support\Str::headline($task->status->value) }}</p></div>
            <div><p class="text-xs text-gray-500">Created date</p><p class="mt-1 text-sm font-medium text-gray-900">{{ $task->created_at?->format('M d, Y') }}</p></div>
            <div><p class="text-xs text-gray-500">Actual hours</p><p class="mt-1 text-sm font-medium text-gray-900">{{ number_format($task->actual_hours, 2) }}</p></div>
            <p class="text-xs text-gray-500 sm:col-span-3">Status changes must use the workflow controls on the task detail page. Actual hours are calculated from finalized time entries.</p>
        </div>
    @endif
</div>

@if ($mode === 'create')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const project = document.getElementById('project_id');
            const assignee = document.getElementById('assigned_employee_id');
            if (!project || !assignee) return;
            const filterAssignees = () => {
                const projectId = project.value;
                [...assignee.options].forEach(option => {
                    if (!option.value) return;
                    const allowed = (option.dataset.projects || '').split(',').includes(projectId);
                    option.hidden = !allowed;
                    option.disabled = !allowed;
                    if (!allowed && option.selected) assignee.value = '';
                });
            };
            project.addEventListener('change', filterAssignees);
            filterAssignees();
        });
    </script>
@endif
