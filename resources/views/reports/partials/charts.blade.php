@if ($chartRows->isNotEmpty())
    @php
        $chartHeight = max(300, min($chartRows->count() * 34, 850));
    @endphp

    <section class="grid grid-cols-1 gap-6 xl:grid-cols-2" aria-label="Report visualizations">
        @if ($reportType === 'projects')
            <article class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <div class="mb-4">
                    <h3 class="text-base font-semibold text-gray-900">Task status distribution</h3>
                    <p class="mt-1 text-sm text-gray-500">Completed versus pending tasks across all filtered projects. Pending includes overdue tasks.</p>
                </div>
                <div class="relative mx-auto h-80 max-w-xl">
                    <canvas data-report-chart="taskStatus" role="img" aria-label="Doughnut chart comparing completed and pending tasks"></canvas>
                </div>
            </article>

            <article class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <div class="mb-4">
                    <h3 class="text-base font-semibold text-gray-900">Completion rate by project</h3>
                    <p class="mt-1 text-sm text-gray-500">Percentage of tasks completed in each filtered project.</p>
                </div>
                <div class="relative overflow-y-auto" style="height: min({{ $chartHeight }}px, 680px)">
                    <div style="height: {{ $chartHeight }}px">
                        <canvas data-report-chart="completionByProject" role="img" aria-label="Horizontal bar chart comparing project completion rates"></canvas>
                    </div>
                </div>
            </article>
        @elseif ($reportType === 'employees')
            <article class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <div class="mb-4">
                    <h3 class="text-base font-semibold text-gray-900">Task workload by employee</h3>
                    <p class="mt-1 text-sm text-gray-500">Active, completed and overdue assignments across all filtered employees. Overdue tasks are a subset of active tasks.</p>
                </div>
                <div class="relative overflow-y-auto" style="height: min({{ $chartHeight }}px, 680px)">
                    <div style="height: {{ $chartHeight }}px">
                        <canvas data-report-chart="workloadByEmployee" role="img" aria-label="Horizontal grouped bar chart showing employee task workload"></canvas>
                    </div>
                </div>
            </article>

            <article class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <div class="mb-4">
                    <h3 class="text-base font-semibold text-gray-900">Hours logged by employee</h3>
                    <p class="mt-1 text-sm text-gray-500">Finalized time entries within the selected date and project filters.</p>
                </div>
                <div class="relative overflow-y-auto" style="height: min({{ $chartHeight }}px, 680px)">
                    <div style="height: {{ $chartHeight }}px">
                        <canvas data-report-chart="hoursByEmployee" role="img" aria-label="Horizontal bar chart showing finalized hours logged by employee"></canvas>
                    </div>
                </div>
            </article>
        @elseif ($reportType === 'departments')
            <article class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <div class="mb-4">
                    <h3 class="text-base font-semibold text-gray-900">Task distribution by department</h3>
                    <p class="mt-1 text-sm text-gray-500">Total, completed and overdue tasks assigned to employees in each department. Overdue tasks are included in total tasks.</p>
                </div>
                <div class="relative overflow-y-auto" style="height: min({{ $chartHeight }}px, 680px)">
                    <div style="height: {{ $chartHeight }}px">
                        <canvas data-report-chart="tasksByDepartment" role="img" aria-label="Horizontal grouped bar chart comparing task counts by department"></canvas>
                    </div>
                </div>
            </article>

            <article class="rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <div class="mb-4">
                    <h3 class="text-base font-semibold text-gray-900">Completion rate by department</h3>
                    <p class="mt-1 text-sm text-gray-500">Completed tasks as a percentage of all tasks assigned to each department.</p>
                </div>
                <div class="relative overflow-y-auto" style="height: min({{ $chartHeight }}px, 680px)">
                    <div style="height: {{ $chartHeight }}px">
                        <canvas data-report-chart="completionByDepartment" role="img" aria-label="Horizontal bar chart comparing department completion rates"></canvas>
                    </div>
                </div>
            </article>
        @endif
    </section>

    <script type="application/json" data-report-chart-data>
        @json($chartData)
    </script>
@else
    <section class="rounded-lg border border-dashed border-gray-300 bg-white px-5 py-8 text-center">
        <p class="text-sm text-gray-500">Charts will appear when report data matches the selected filters.</p>
    </section>
@endif
