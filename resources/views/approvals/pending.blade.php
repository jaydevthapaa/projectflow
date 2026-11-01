<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Pending Approvals</h2>
            <p class="mt-1 text-sm text-gray-500">Review employee submissions for projects you manage.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex items-center justify-between gap-3">
                <p class="text-sm text-gray-600">{{ $submissions->total() }} submission(s) waiting for review.</p>
            </div>

            <div class="space-y-5">
                @forelse ($submissions as $submission)
                    <article class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Awaiting review</p>
                                <h3 class="mt-1 text-lg font-semibold text-gray-900">
                                    <a href="{{ route('tasks.show', $submission->task) }}#review-timeline" class="hover:text-indigo-700">{{ $submission->task->title }}</a>
                                </h3>
                                <p class="mt-1 text-sm text-gray-500">
                                    {{ $submission->task->project->name }} · Submitted by {{ $submission->submittedBy?->name ?? 'Former user' }}
                                </p>
                                <time class="mt-1 block text-xs text-gray-500" datetime="{{ $submission->submitted_at?->toAtomString() }}">
                                    {{ $submission->submitted_at?->format('M d, Y g:i A') }}
                                </time>
                            </div>
                            <a href="{{ route('tasks.show', $submission->task) }}#review-timeline" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">View task and history</a>
                        </div>

                        <div class="mt-4 rounded-md bg-gray-50 p-4">
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Employee submission notes</h4>
                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-gray-700">{{ $submission->notes }}</p>
                        </div>

                        <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-2">
                            <form method="POST" action="{{ route('approvals.approve', $submission) }}" class="space-y-3 rounded-md border border-green-200 p-4">
                                @csrf
                                <div>
                                    <h4 class="font-semibold text-green-800">Approve submission</h4>
                                    <p class="mt-1 text-xs text-gray-500">Approval completes the task and records your decision.</p>
                                </div>
                                <div>
                                    <label for="approve-comment-{{ $submission->id }}" class="mb-1 block text-sm font-medium text-gray-700">Optional reviewer comment</label>
                                    <textarea id="approve-comment-{{ $submission->id }}" name="comment" rows="2" maxlength="10000" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-green-500 focus:ring-green-500" placeholder="Add an optional note."></textarea>
                                </div>
                                <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-semibold text-white hover:bg-green-800" onclick="return confirm('Approve this submission and complete the task?')">Approve and complete</button>
                            </form>

                            <form method="POST" action="{{ route('approvals.request-changes', $submission) }}" class="space-y-3 rounded-md border border-amber-200 p-4">
                                @csrf
                                <div>
                                    <h4 class="font-semibold text-amber-800">Request changes</h4>
                                    <p class="mt-1 text-xs text-gray-500">A clear comment is required. The employee can revise and resubmit.</p>
                                </div>
                                <div>
                                    <label for="changes-comment-{{ $submission->id }}" class="mb-1 block text-sm font-medium text-gray-700">Required feedback</label>
                                    <textarea id="changes-comment-{{ $submission->id }}" name="comment" rows="2" required minlength="3" maxlength="10000" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500" placeholder="Explain what needs to be changed."></textarea>
                                </div>
                                <button type="submit" class="rounded-md bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700" onclick="return confirm('Request changes to this submission?')">Request changes</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="rounded-lg bg-white p-10 text-center shadow-sm ring-1 ring-gray-200">
                        <h3 class="text-base font-semibold text-gray-900">No pending approvals</h3>
                        <p class="mt-1 text-sm text-gray-500">New employee submissions will appear here.</p>
                    </div>
                @endforelse
            </div>

            <div>{{ $submissions->links() }}</div>
        </div>
    </div>
</x-app-layout>
