<section class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
    <form method="GET" action="{{ route('reports.'.$reportType) }}" class="grid grid-cols-1 gap-4 md:grid-cols-4">
        <div>
            <label for="date_from" class="mb-1 block text-sm font-medium text-gray-700">From date</label>
            <input id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        </div>
        <div>
            <label for="date_to" class="mb-1 block text-sm font-medium text-gray-700">To date</label>
            <input id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        </div>
        <div>
            <label for="project_id" class="mb-1 block text-sm font-medium text-gray-700">Project</label>
            <select id="project_id" name="project_id" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">All visible projects</option>
                @foreach ($projects as $project)
                    <option value="{{ $project->id }}" @selected((string) ($filters['project_id'] ?? '') === (string) $project->id)>{{ $project->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="department_id" class="mb-1 block text-sm font-medium text-gray-700">Department</label>
            <select id="department_id" name="department_id" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">All visible departments</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}" @selected((string) ($filters['department_id'] ?? '') === (string) $department->id)>{{ $department->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex flex-wrap items-center gap-2 md:col-span-4">
            <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">Apply filters</button>
            <a href="{{ route('reports.'.$reportType) }}" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Clear</a>
            <span class="mx-1 hidden h-6 border-l border-gray-200 md:inline-block"></span>
            @foreach (['csv' => 'CSV', 'xlsx' => 'Excel', 'pdf' => 'PDF'] as $format => $label)
                <a href="{{ route('reports.export', array_merge(['report' => $reportType, 'format' => $format], request()->query())) }}" class="rounded-md border border-indigo-200 px-3 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Export {{ $label }}</a>
            @endforeach
        </div>
    </form>
    @if ($errors->has('export'))
        <p class="mt-3 text-sm text-red-600">{{ $errors->first('export') }}</p>
    @endif
    @if ($errors->any() && ! $errors->has('export'))
        <div class="mt-3 space-y-1 text-sm text-red-600">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif
    <p class="mt-3 text-xs text-gray-500">Date range filters task metrics by task creation date and logged hours by time-entry start date.</p>
</section>
