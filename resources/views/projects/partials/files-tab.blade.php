<section class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h3 class="text-base font-semibold text-gray-900">Project files</h3>
            <p class="mt-1 text-sm text-gray-500">Existing attachment metadata associated directly with this project.</p>
        </div>
        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700">{{ $project->attachments->count() }} files</span>
    </div>

    <div class="mt-5 divide-y divide-gray-100">
        @forelse ($project->attachments as $attachment)
            <div class="flex items-center justify-between gap-4 py-3">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="rounded-md bg-gray-100 p-2 text-gray-500" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 2v6h6M8 13h8M8 17h8"/></svg>
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-gray-900">{{ \Illuminate\Support\Str::afterLast($attachment->path, '/') }}</p>
                        <p class="text-xs text-gray-500">{{ $attachment->uploader?->name ?? 'Unknown uploader' }} · {{ $attachment->created_at?->format('M d, Y') }}</p>
                    </div>
                </div>
                <span class="shrink-0 text-xs text-gray-400">{{ $attachment->disk }} storage</span>
            </div>
        @empty
            <div class="py-10 text-center">
                <p class="text-sm font-medium text-gray-900">No project files yet</p>
                <p class="mt-1 text-sm text-gray-500">File upload and download will be enabled when the attachment FileService is implemented.</p>
            </div>
        @endforelse
    </div>
</section>
