<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    {{ match ($dashboardRole) {
                        'Super Admin' => 'System Dashboard',
                        'Manager' => 'Management Dashboard',
                        'Employee' => 'My Work Dashboard',
                        'Viewer' => 'Portfolio Dashboard',
                        default => 'Dashboard',
                    } }}
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Welcome back, {{ auth()->user()->name }}. Here is your current ProjectFlow overview.
                </p>
            </div>
            <p class="text-sm text-gray-500">{{ now()->format('l, F j, Y') }}</p>
        </div>
    </x-slot>

    @php
        $cards = [
            ['label' => 'Projects', 'value' => $metrics['projects_count'], 'hint' => 'Projects in your dashboard scope', 'tone' => 'indigo', 'url' => route('projects.index')],
            ['label' => 'Tasks', 'value' => $metrics['tasks_count'], 'hint' => 'Tasks in your dashboard scope', 'tone' => 'slate', 'url' => route('tasks.index')],
            ['label' => 'Completed tasks', 'value' => $metrics['completed_tasks_count'], 'hint' => 'Approved and completed work', 'tone' => 'emerald', 'url' => route('tasks.index', ['status' => 'completed'])],
            ['label' => 'Overdue tasks', 'value' => $metrics['overdue_tasks_count'], 'hint' => 'Past deadline and not completed', 'tone' => 'rose', 'url' => route('tasks.index', ['overdue' => 1])],
        ];

        if ($dashboardRole === 'Super Admin') {
            $cards[] = ['label' => 'Active users', 'value' => $metrics['active_users_count'], 'hint' => $metrics['users_count'].' total user accounts', 'tone' => 'sky', 'url' => route('admin.users.index', ['status' => 'active'])];
            $cards[] = ['label' => 'Departments', 'value' => $metrics['departments_count'], 'hint' => 'Organization departments', 'tone' => 'violet', 'url' => route('admin.departments.index')];
            $cards[] = ['label' => 'Pending approvals', 'value' => $metrics['pending_approvals_count'], 'hint' => 'Submissions awaiting review', 'tone' => 'amber', 'url' => route('approvals.pending')];
        } elseif ($dashboardRole === 'Manager') {
            $cards[] = ['label' => 'Active projects', 'value' => $metrics['active_projects_count'], 'hint' => 'Projects currently active', 'tone' => 'sky', 'url' => route('projects.index', ['status' => 'active'])];
            $cards[] = ['label' => 'Team members', 'value' => $metrics['team_members_count'], 'hint' => 'Members across managed projects · open your project teams', 'tone' => 'violet', 'url' => route('projects.index')];
            $cards[] = ['label' => 'Pending approvals', 'value' => $metrics['pending_approvals_count'], 'hint' => 'Submissions awaiting your review', 'tone' => 'amber', 'url' => route('approvals.pending')];
        } elseif ($dashboardRole === 'Employee') {
            $cards[] = ['label' => 'In progress', 'value' => $metrics['in_progress_tasks_count'], 'hint' => 'Assigned tasks you are working on', 'tone' => 'sky', 'url' => route('tasks.index', ['status' => 'in_progress'])];
            $cards[] = ['label' => 'Changes required', 'value' => $metrics['changes_required_tasks_count'], 'hint' => 'Tasks needing your revision', 'tone' => 'amber', 'url' => route('tasks.index', ['status' => 'changes_required'])];
            $cards[] = ['label' => 'Active timers', 'value' => $metrics['active_timers_count'], 'hint' => 'Timers currently running', 'tone' => 'violet', 'url' => route('my-time')];
        } else {
            $cards[] = ['label' => 'Active projects', 'value' => $metrics['active_projects_count'], 'hint' => 'Projects currently active', 'tone' => 'sky', 'url' => route('projects.index', ['status' => 'active'])];
            $cards[] = ['label' => 'In progress', 'value' => $metrics['in_progress_tasks_count'], 'hint' => 'Tasks currently being worked on', 'tone' => 'violet', 'url' => route('tasks.index', ['status' => 'in_progress'])];
        }
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($cards as $card)
                    @php
                        $toneClasses = match ($card['tone']) {
                            'emerald' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                            'rose' => 'border-rose-200 bg-rose-50 text-rose-700',
                            'amber' => 'border-amber-200 bg-amber-50 text-amber-700',
                            'sky' => 'border-sky-200 bg-sky-50 text-sky-700',
                            'violet' => 'border-violet-200 bg-violet-50 text-violet-700',
                            'slate' => 'border-slate-200 bg-slate-50 text-slate-700',
                            default => 'border-indigo-200 bg-indigo-50 text-indigo-700',
                        };
                    @endphp
                    <a href="{{ $card['url'] }}"
                       aria-label="{{ $card['label'] }}: {{ number_format((int) $card['value']) }}. {{ $card['hint'] }}"
                       class="group block h-full rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition duration-150 hover:-translate-y-0.5 hover:border-indigo-300 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium text-gray-500">{{ $card['label'] }}</p>
                                <p class="mt-2 text-3xl font-semibold tracking-tight text-gray-900">{{ number_format((int) $card['value']) }}</p>
                            </div>
                            <span class="rounded-lg border px-2.5 py-1 text-xs font-semibold {{ $toneClasses }}">{{ $dashboardRole }}</span>
                        </div>
                        <div class="mt-3 flex items-center justify-between gap-2">
                            <p class="text-xs text-gray-500">{{ $card['hint'] }}</p>
                            <span aria-hidden="true" class="shrink-0 text-sm text-gray-400 transition-transform group-hover:translate-x-1 group-hover:text-indigo-600">→</span>
                        </div>
                    </a>
                @endforeach
            </section>

            <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-2">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">Task status overview</h3>
                            <p class="mt-1 text-sm text-gray-500">Status distribution for tasks visible on your dashboard.</p>
                        </div>
                        <a href="{{ route('tasks.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">View tasks</a>
                    </div>

                    <div class="mt-5 space-y-4">
                        @foreach ($taskStatusBreakdown as $status)
                            @php
                                $percentage = $metrics['tasks_count'] > 0
                                    ? round(($status['count'] / $metrics['tasks_count']) * 100, 1)
                                    : 0;
                                $barColor = match ($status['value']) {
                                    'completed' => 'bg-emerald-500',
                                    'under_review' => 'bg-amber-500',
                                    'changes_required' => 'bg-rose-500',
                                    'in_progress' => 'bg-sky-500',
                                    'assigned' => 'bg-indigo-500',
                                    default => 'bg-gray-400',
                                };
                            @endphp
                            <div>
                                <div class="mb-1.5 flex items-center justify-between text-sm">
                                    <span class="font-medium text-gray-700">{{ $status['label'] }}</span>
                                    <span class="tabular-nums text-gray-500">{{ $status['count'] }} <span class="text-gray-400">({{ number_format($percentage, 1) }}%)</span></span>
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-gray-100">
                                    <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $percentage }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </article>

                @if (auth()->user()->can('view time entries'))
                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="text-base font-semibold text-gray-900">This week's time</h3>
                    <p class="mt-1 text-sm text-gray-500">{{ $weekStart->format('M j') }} – {{ $weekEnd->format('M j, Y') }}</p>
                    <p class="mt-4 text-3xl font-semibold tracking-tight text-gray-900">{{ number_format($metrics['weekly_hours'], 2) }} <span class="text-base font-medium text-gray-500">hours</span></p>
                    <p class="mt-2 text-xs text-gray-500">
                        @if ($dashboardRole === 'Employee')
                            Your finalized time entries.
                        @elseif ($dashboardRole === 'Manager')
                            Finalized time entries across your managed projects.
                        @elseif ($dashboardRole === 'Viewer')
                            Organization-wide finalized time entries.
                        @else
                            Organization-wide finalized time entries.
                        @endif
                    </p>
                    @if ($dashboardRole === 'Employee')
                        <a href="{{ route('my-time') }}" class="mt-5 inline-flex text-sm font-medium text-indigo-600 hover:text-indigo-800">Open My Time</a>
                    @elseif (in_array($dashboardRole, ['Super Admin', 'Manager'], true))
                        <a href="{{ route('my-time') }}" class="mt-5 inline-flex text-sm font-medium text-indigo-600 hover:text-indigo-800">Open My Time</a>
                    @endif
                </article>
                @endif
            </section>

            <section class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <article class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                        <div>
                            <h3 class="font-semibold text-gray-900">{{ $dashboardRole === 'Employee' ? 'My projects' : ($dashboardRole === 'Manager' ? 'Projects you manage' : 'Recent projects') }}</h3>
                            <p class="mt-1 text-sm text-gray-500">Latest projects in your dashboard scope.</p>
                        </div>
                        <a href="{{ route('projects.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">All projects</a>
                    </div>
                    <div class="divide-y divide-gray-100">
                        @forelse ($projects as $project)
                            <div class="px-5 py-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <a href="{{ route('projects.show', $project) }}" class="font-medium text-gray-900 hover:text-indigo-700">{{ $project->name }}</a>
                                        <p class="mt-1 text-xs text-gray-500">Manager: {{ $project->manager?->name ?? 'Unassigned' }} · {{ $project->tasks_count }} tasks</p>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">{{ str($project->status->value)->replace('_', ' ')->title() }}</span>
                                </div>
                                <div class="mt-3 flex items-center gap-3">
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-gray-100">
                                        <div class="h-full rounded-full bg-indigo-500" style="width: {{ $project->progress_percent }}%"></div>
                                    </div>
                                    <span class="w-12 text-right text-xs tabular-nums text-gray-500">{{ number_format($project->progress_percent, 0) }}%</span>
                                </div>
                            </div>
                        @empty
                            <p class="px-5 py-8 text-center text-sm text-gray-500">No projects to display yet.</p>
                        @endforelse
                    </div>
                </article>

                <article class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                        <div>
                            <h3 class="font-semibold text-gray-900">{{ $dashboardRole === 'Employee' ? 'My assigned tasks' : 'Recently updated tasks' }}</h3>
                            <p class="mt-1 text-sm text-gray-500">Latest task activity in your dashboard scope.</p>
                        </div>
                        <a href="{{ route('tasks.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">All tasks</a>
                    </div>
                    <div class="divide-y divide-gray-100">
                        @forelse ($recentTasks as $task)
                            <div class="flex items-start justify-between gap-3 px-5 py-4">
                                <div class="min-w-0">
                                    <a href="{{ route('tasks.show', $task) }}" class="font-medium text-gray-900 hover:text-indigo-700">{{ $task->title }}</a>
                                    <p class="mt-1 text-xs text-gray-500">{{ $task->project?->name }} · {{ $task->deadline?->format('M j, Y') ?? 'No deadline' }}</p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">{{ str($task->status->value)->replace('_', ' ')->title() }}</span>
                                    <p class="mt-1 text-xs text-gray-400">{{ str($task->priority->value)->title() }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="px-5 py-8 text-center text-sm text-gray-500">No tasks to display yet.</p>
                        @endforelse
                    </div>
                </article>
            </section>

            @if (in_array($dashboardRole, ['Super Admin', 'Manager'], true))
                <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                        <div>
                            <h3 class="font-semibold text-gray-900">Pending approvals</h3>
                            <p class="mt-1 text-sm text-gray-500">Submissions awaiting a review decision.</p>
                        </div>
                        <a href="{{ route('approvals.pending') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Open approvals</a>
                    </div>
                    <div class="divide-y divide-gray-100">
                        @forelse ($pendingApprovals as $submission)
                            <div class="flex items-center justify-between gap-4 px-5 py-4">
                                <div class="min-w-0">
                                    <a href="{{ route('tasks.show', $submission->task) }}" class="font-medium text-gray-900 hover:text-indigo-700">{{ $submission->task?->title ?? 'Task unavailable' }}</a>
                                    <p class="mt-1 text-xs text-gray-500">{{ $submission->task?->project?->name }} · Submitted by {{ $submission->submittedBy?->name ?? 'Former user' }}</p>
                                </div>
                                <span class="shrink-0 text-xs text-gray-500">{{ $submission->submitted_at?->diffForHumans() }}</span>
                            </div>
                        @empty
                            <p class="px-5 py-8 text-center text-sm text-gray-500">There are no pending approvals.</p>
                        @endforelse
                    </div>
                </section>
            @endif

            <div class="flex flex-wrap gap-3">
                @can('create', App\Models\Project::class)
                    <a href="{{ route('projects.create') }}" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">Create project</a>
                @endcan
                @if ($projects->isNotEmpty() && auth()->user()->can('create tasks'))
                    <a href="{{ route('tasks.create', ['project_id' => $projects->first()->id]) }}" class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Create task</a>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
