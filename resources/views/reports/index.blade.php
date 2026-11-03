<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Reports</h2>
                <p class="mt-1 text-sm text-gray-500">Project and workflow reporting for operational planning.</p>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 lg:px-8 md:grid-cols-3">
            <a href="{{ route('reports.projects') }}" class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200 transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h10.5"/></svg>
                </div>
                <h3 class="font-semibold text-gray-900">Project report</h3>
                <p class="mt-2 text-sm text-gray-500">Task totals, completion, pending work, overdue items and average completion time by project.</p>
            </a>

            <a href="{{ route('reports.employees') }}" class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200 transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-lg bg-sky-50 text-sky-700">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M16 18.25a4.75 4.75 0 00-8 0M12 12.25a3.25 3.25 0 100-6.5 3.25 3.25 0 000 6.5zm7.25 6a4.5 4.5 0 00-2.75-3.8M17.5 5.8a3 3 0 010 5.8"/></svg>
                </div>
                <h3 class="font-semibold text-gray-900">Employee workload report</h3>
                <p class="mt-2 text-sm text-gray-500">Active, completed and overdue assigned tasks alongside recorded working hours.</p>
            </a>

            <a href="{{ route('reports.departments') }}" class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200 transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 20.25h16M6.75 20V8.5l5.25-4 5.25 4V20M9.5 11.25h.01M14.5 11.25h.01M9.5 15.25h.01M14.5 15.25h.01"/></svg>
                </div>
                <h3 class="font-semibold text-gray-900">Department report</h3>
                <p class="mt-2 text-sm text-gray-500">Department participation, project coverage, task completion and overdue rates.</p>
            </a>
        </div>
        <div class="mx-auto mt-6 max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs text-gray-500">Managers see only projects they manage. Viewers have read-only access. Reports describe team and workflow activity; they do not rank individual employee productivity.</p>
        </div>
    </div>
</x-app-layout>
