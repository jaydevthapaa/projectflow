<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="mb-1 text-sm text-gray-500"><a href="{{ route('tasks.index') }}" class="hover:text-indigo-700">Tasks</a> / <a href="{{ route('projects.show', $task->project) }}" class="hover:text-indigo-700">{{ $task->project->name }}</a></div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ $task->title }}</h2>
                <p class="mt-1 text-sm text-gray-500">Created by {{ $task->creator?->name ?? 'Unknown user' }} on {{ $task->created_at?->format('M d, Y') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('update', $task)
                    <a href="{{ route('tasks.edit', $task) }}" class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Edit task</a>
                @endcan
                @if ($canDelete)
                    <form method="POST" action="{{ route('tasks.destroy', $task) }}" onsubmit="return confirm('Archive this task?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="rounded-md border border-red-200 px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50">Archive</button>
                    </form>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('success') }}</div>
            @endif

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <section class="space-y-6 lg:col-span-2">
                    <div class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Current status</p>
                                <p class="mt-1 text-lg font-semibold text-gray-900">{{ \Illuminate\Support\Str::headline($task->status->value) }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Priority</p>
                                <p class="mt-1 text-sm font-semibold text-gray-900">{{ \Illuminate\Support\Str::headline($task->priority->value) }}</p>
                            </div>
                        </div>

                        @if ($allowedTransitions->isNotEmpty())
                            <form method="POST" action="{{ route('tasks.status.update', $task) }}" class="mt-5 flex flex-col gap-3 border-t border-gray-100 pt-5 sm:flex-row sm:items-end">
                                @csrf @method('PUT')
                                <div class="flex-1">
                                    <label for="status" class="mb-1 block text-sm font-medium text-gray-700">Move task to</label>
                                    <select id="status" name="status" required class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        <option value="">Choose next status</option>
                                        @foreach ($allowedTransitions as $nextStatus)
                                            <option value="{{ $nextStatus->value }}">{{ \Illuminate\Support\Str::headline($nextStatus->value) }}</option>
                                        @endforeach
                                    </select>
                                    @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Update status</button>
                            </form>
                        @elseif ($task->status === \App\Enums\TaskStatus::Completed)
                            <p class="mt-5 border-t border-gray-100 pt-4 text-sm text-green-700">This task is completed. Completed tasks cannot be reopened.</p>
                        @endif
                    </div>

                    <section class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="text-base font-semibold text-gray-900">Time tracking</h3>
                                <p class="mt-1 text-sm text-gray-500">Track focused work or add a completed manual entry from My Time.</p>
                            </div>
                            <a href="{{ route('my-time') }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">My Time</a>
                        </div>

                        @if ($canTrackTime)
                            @if ($activeTimer && (int) $activeTimer->task_id === (int) $task->getKey())
                                <form method="POST" action="{{ route('time-entries.stop', $activeTimer) }}" class="mt-4 space-y-3 rounded-md border border-indigo-100 bg-indigo-50 p-4">
                                    @csrf
                                    <p class="text-sm font-semibold text-indigo-900">Timer running since {{ $activeTimer->started_at->format('M d, g:i A') }}</p>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label for="stop-break-minutes" class="mb-1 block text-sm font-medium text-gray-700">Break minutes</label>
                                            <input id="stop-break-minutes" name="break_minutes" type="number" min="0" max="1440" value="0" required class="block w-full rounded-md border-gray-300 text-sm">
                                        </div>
                                        <div>
                                            <label for="stop-time-notes" class="mb-1 block text-sm font-medium text-gray-700">Notes (optional)</label>
                                            <input id="stop-time-notes" name="notes" type="text" maxlength="2000" class="block w-full rounded-md border-gray-300 text-sm" placeholder="What did you work on?">
                                        </div>
                                    </div>
                                    <button type="submit" class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Stop timer</button>
                                </form>
                            @elseif ($activeTimer)
                                <div class="mt-4 rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                                    You already have a timer running for <a class="font-semibold underline" href="{{ route('tasks.show', $activeTimer->task) }}">{{ $activeTimer->task?->title ?? 'another task' }}</a>. Stop it before starting another timer.
                                </div>
                            @else
                                <form method="POST" action="{{ route('tasks.time-entries.start', $task) }}" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                                    @csrf
                                    <div class="flex-1">
                                        <label for="timer-notes" class="mb-1 block text-sm font-medium text-gray-700">Timer notes (optional)</label>
                                        <input id="timer-notes" name="notes" type="text" maxlength="2000" class="block w-full rounded-md border-gray-300 text-sm" placeholder="Describe your work">
                                    </div>
                                    <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Start timer</button>
                                </form>
                            @endif
                        @endif

                        @if ($timeEntries->isNotEmpty())
                            <div class="mt-5 border-t border-gray-100 pt-4">
                                <h4 class="text-sm font-semibold text-gray-900">Recorded time on this task</h4>
                                <div class="mt-3 space-y-3">
                                    @foreach ($timeEntries as $entry)
                                        <div class="flex flex-wrap items-start justify-between gap-2 text-sm">
                                            <div>
                                                <p class="font-medium text-gray-800">{{ $entry->user?->name ?? 'Former user' }} · {{ $entry->started_at->format('M d, Y g:i A') }}</p>
                                                <p class="mt-1 text-xs text-gray-500">{{ $entry->notes ?: 'No notes' }}</p>
                                            </div>
                                            <span class="font-semibold text-gray-900">{{ $entry->total_minutes !== null ? number_format($entry->total_minutes / 60, 2).' h' : 'Running' }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @elseif (! $canTrackTime)
                            <p class="mt-4 text-sm text-gray-500">No time entries are visible to your account for this task.</p>
                        @endif
                    </section>

                    <div class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <h3 class="text-base font-semibold text-gray-900">Description</h3>
                        <div class="mt-3 whitespace-pre-line text-sm leading-6 text-gray-700">{{ $task->description ?: 'No description provided.' }}</div>
                    </div>

                    <section class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <div class="flex items-center justify-between gap-3">
                            <div><h3 class="text-base font-semibold text-gray-900">Task files</h3><p class="mt-1 text-sm text-gray-500">Private files attached to this task.</p></div>
                            <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs text-gray-700">{{ $task->attachments->count() }}</span>
                        </div>
                        @can('create', [\App\Models\TaskAttachment::class, $task])
                            <x-attachments.upload-form :action="route('tasks.attachments.store', $task)" />
                        @endcan
                        <div class="mt-4"><x-attachments.file-list :attachments="$task->attachments" /></div>
                    </section>

                    @if ($canSubmit)
                        <section class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
                            <h3 class="text-base font-semibold text-gray-900">Submit work for review</h3>
                            <p class="mt-1 text-sm text-gray-500">Describe what you completed. Attachments will be available in Phase 6.</p>
                            <form method="POST" action="{{ route('tasks.submissions.store', $task) }}" class="mt-4 space-y-3">
                                @csrf
                                <div>
                                    <label for="submission-notes" class="mb-1 block text-sm font-medium text-gray-700">Submission notes</label>
                                    <textarea id="submission-notes" name="notes" rows="5" required minlength="3" maxlength="10000" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Summarize the work completed and anything the reviewer should check.">{{ old('notes') }}</textarea>
                                    @error('notes') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                    @error('submission') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div class="flex justify-end">
                                    <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Submit for review</button>
                                </div>
                            </form>
                        </section>
                    @endif

                    <section id="review-timeline" class="scroll-mt-6 rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-semibold text-gray-900">Submission & review timeline</h3>
                                <p class="mt-1 text-sm text-gray-500">Every submission and reviewer decision is retained.</p>
                            </div>
                            <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">{{ $task->submissions->count() }} submissions</span>
                        </div>

                        <ol class="mt-5 space-y-5">
                            @forelse ($task->submissions as $submission)
                                <li class="relative border-l-2 border-indigo-200 pl-5">
                                    <span class="absolute -left-[5px] top-1 h-2 w-2 rounded-full bg-indigo-600 ring-4 ring-white"></span>
                                    <p class="text-sm font-semibold text-gray-900">{{ $loop->first ? 'Submitted' : 'Resubmitted' }}</p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ $submission->submittedBy?->name ?? 'Former user' }} · {{ $submission->submitted_at?->format('M d, Y g:i A') }}
                                    </p>
                                    @if ($submission->notes)
                                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-gray-700">{{ $submission->notes }}</p>
                                    @endif
                                    @can('create', [\App\Models\TaskAttachment::class, $submission])
                                        <x-attachments.upload-form :action="route('submissions.attachments.store', $submission)" label="Add files to this submission" />
                                    @endcan
                                    @if ($submission->attachments->isNotEmpty())
                                        <div class="mt-3 rounded-md bg-gray-50 px-3"><x-attachments.file-list :attachments="$submission->attachments" /></div>
                                    @endif

                                    @foreach ($submission->approvals as $approval)
                                        <div class="mt-4 border-l-2 {{ $approval->decision === \App\Enums\ApprovalDecision::Approved ? 'border-green-300' : 'border-amber-300' }} pl-5">
                                            <span class="text-sm font-semibold {{ $approval->decision === \App\Enums\ApprovalDecision::Approved ? 'text-green-700' : 'text-amber-700' }}">
                                                Reviewed — {{ $approval->decision === \App\Enums\ApprovalDecision::Approved ? 'Approved' : 'Changes requested' }}
                                            </span>
                                            <p class="mt-1 text-xs text-gray-500">
                                                {{ $approval->reviewer?->name ?? 'Former reviewer' }} · {{ $approval->reviewed_at?->format('M d, Y g:i A') }}
                                            </p>
                                            @if ($approval->comment)
                                                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-gray-700">{{ $approval->comment }}</p>
                                            @endif
                                        </div>
                                    @endforeach
                                </li>
                            @empty
                                <li class="text-sm text-gray-500">No submissions have been made yet.</li>
                            @endforelse
                        </ol>
                    </section>

                    <section id="comments" class="scroll-mt-6 rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-semibold text-gray-900">Comments</h3>
                                <p class="mt-1 text-sm text-gray-500">Discuss progress and mention project participants with @email@example.com. Mentions are optional.</p>
                            </div>
                            <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">{{ $task->comments->count() }}</span>
                        </div>

                        @if ($canComment)
                            <form method="POST" action="{{ route('tasks.comments.store', $task) }}" class="mt-5">
                                @csrf
                                <label for="body" class="mb-1 block text-sm font-medium text-gray-700">Add a comment</label>
                                <textarea id="body" name="body" rows="4" maxlength="5000" required placeholder="Write a comment. Mention a project participant with @email@example.com" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('body') }}</textarea>
                                @error('body') <p role="alert" class="mt-1 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</p> @enderror
                                <div class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    <p class="text-xs text-gray-500">Available mentions: {{ $mentionableUsers->pluck('email')->join(', ') ?: 'No other active project participants' }}</p>
                                    <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Post comment</button>
                                </div>
                            </form>
                        @endif

                        <div class="mt-6 divide-y divide-gray-100">
                            @forelse ($task->comments as $comment)
                                <article class="py-4 first:pt-0 last:pb-0">
                                    <div class="flex items-center justify-between gap-3">
                                        <p class="text-sm font-semibold text-gray-900">{{ $comment->user?->name ?? 'Former user' }}</p>
                                        <time class="text-xs text-gray-500" datetime="{{ $comment->created_at?->toAtomString() }}">{{ $comment->created_at?->format('M d, Y g:i A') }}</time>
                                    </div>
                                    <p class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-gray-700">{{ $comment->body }}</p>
                                    @if ($comment->mentions->isNotEmpty())
                                        <div class="mt-3 flex flex-wrap items-center gap-2">
                                            <span class="text-xs text-gray-500">Mentioned:</span>
                                            @foreach ($comment->mentions as $mention)
                                                @if ($mention->mentionedUser)
                                                    <span class="rounded-full bg-indigo-50 px-2 py-1 text-xs font-medium text-indigo-700">{{ $mention->mentionedUser->name }}</span>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                    @if ($comment->attachments->isNotEmpty())
                                        <div class="mt-3 rounded-md bg-gray-50 px-3"><x-attachments.file-list :attachments="$comment->attachments" /></div>
                                    @endif
                                    @can('create', [\App\Models\TaskAttachment::class, $comment])
                                        <x-attachments.upload-form :action="route('comments.attachments.store', $comment)" label="Attach files to this comment" />
                                    @endcan
                                </article>
                            @empty
                                <p class="py-8 text-center text-sm text-gray-500">No comments yet.</p>
                            @endforelse
                        </div>
                    </section>
                </section>

                <aside class="space-y-6">
                    <section class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <h3 class="text-base font-semibold text-gray-900">Task details</h3>
                        <dl class="mt-4 space-y-4 text-sm">
                            <div><dt class="text-xs text-gray-500">Project</dt><dd class="mt-1 font-medium text-gray-900"><a href="{{ route('projects.show', $task->project) }}" class="text-indigo-700 hover:text-indigo-900">{{ $task->project->name }}</a></dd></div>
                            <div><dt class="text-xs text-gray-500">Assigned employee</dt><dd class="mt-1 font-medium text-gray-900">{{ $task->assignees->pluck('name')->join(', ') ?: 'Unassigned' }}</dd></div>
                            <div><dt class="text-xs text-gray-500">Deadline</dt><dd class="mt-1 font-medium text-gray-900">{{ $task->deadline?->format('M d, Y') ?? 'Not set' }}</dd></div>
                            <div><dt class="text-xs text-gray-500">Estimated hours</dt><dd class="mt-1 font-medium text-gray-900">{{ $timeSummary['estimated_hours'] === null ? 'Not set' : number_format($timeSummary['estimated_hours'], 2).' h' }}</dd></div>
                            <div><dt class="text-xs text-gray-500">Actual hours</dt><dd class="mt-1 font-medium text-gray-900">{{ number_format($timeSummary['actual_hours'], 2) }} h</dd></div>
                            @if ($timeSummary['variance_hours'] !== null)
                                <div>
                                    <dt class="text-xs text-gray-500">Variance</dt>
                                    <dd class="mt-1 font-semibold {{ $timeSummary['is_overrun'] ? 'text-red-700' : 'text-green-700' }}">{{ $timeSummary['variance_hours'] > 0 ? '+' : '' }}{{ number_format($timeSummary['variance_hours'], 2) }} h
                                        @if ($timeSummary['is_overrun']) <span class="ml-1 text-xs font-medium">Over estimate</span> @endif
                                    </dd>
                                </div>
                            @endif
                            <div><dt class="text-xs text-gray-500">Created date</dt><dd class="mt-1 font-medium text-gray-900">{{ $task->created_at?->format('M d, Y g:i A') }}</dd></div>
                            <div><dt class="text-xs text-gray-500">Completion date</dt><dd class="mt-1 font-medium text-gray-900">{{ $task->completed_at?->format('M d, Y g:i A') ?? 'Not completed' }}</dd></div>
                        </dl>
                    </section>

                    <section class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-base font-semibold text-gray-900">Status history</h3>
                            <span class="text-xs text-gray-500">{{ $task->statusHistory->count() }} events</span>
                        </div>
                        <ol class="mt-4 space-y-4">
                            @forelse ($task->statusHistory as $history)
                                <li class="relative border-l border-gray-200 pl-4">
                                    <span class="absolute -left-1 top-1 h-2 w-2 rounded-full bg-indigo-500"></span>
                                    <p class="text-sm font-medium text-gray-900">
                                        @if ($history->from_status)
                                            {{ \Illuminate\Support\Str::headline($history->from_status) }} → {{ \Illuminate\Support\Str::headline($history->to_status) }}
                                        @else
                                            Task created in {{ \Illuminate\Support\Str::headline($history->to_status) }}
                                        @endif
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500">{{ $history->changedBy?->name ?? 'System/unknown user' }} · {{ $history->created_at?->format('M d, Y g:i A') }}</p>
                                </li>
                            @empty
                                <li class="text-sm text-gray-500">No status history recorded.</li>
                            @endforelse
                        </ol>
                    </section>
                </aside>
            </div>
        </div>
    </div>

            <section id="activity-feed" class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">Task activity</h3>
                        <p class="mt-1 text-sm text-gray-500">Audit trail for changes, assignments, reviews, files and time entries.</p>
                    </div>
                    <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">{{ $activityFeed->count() }} events</span>
                </div>
                <ol class="mt-5 space-y-4">
                    @forelse ($activityFeed as $activity)
                        <li class="relative border-l-2 border-indigo-100 pl-5">
                            <span class="absolute -left-[5px] top-1 h-2 w-2 rounded-full bg-indigo-500 ring-4 ring-white"></span>
                            <p class="text-sm font-medium text-gray-900">{{ $activity->description }}</p>
                            <p class="mt-1 text-xs text-gray-500">
                                {{ $activity->properties['actor_name'] ?? $activity->user?->name ?? 'System' }}
                                · {{ $activity->created_at?->format('M d, Y g:i:s A') }}
                                <span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5">{{ $activity->action }}</span>
                            </p>
                            @if (! empty($activity->properties['before']) || ! empty($activity->properties['after']))
                                <details class="mt-2 text-xs text-gray-600">
                                    <summary class="cursor-pointer">View changes</summary>
                                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                        @if (! empty($activity->properties['before']))
                                            <div><strong>Before</strong><pre class="mt-1 overflow-x-auto rounded bg-gray-50 p-2">{{ json_encode($activity->properties['before'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre></div>
                                        @endif
                                        @if (! empty($activity->properties['after']))
                                            <div><strong>After</strong><pre class="mt-1 overflow-x-auto rounded bg-gray-50 p-2">{{ json_encode($activity->properties['after'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre></div>
                                        @endif
                                    </div>
                                </details>
                            @endif
                        </li>
                    @empty
                        <li class="text-sm text-gray-500">No task activity has been recorded yet.</li>
                    @endforelse
                </ol>
            </section>

</x-app-layout>
