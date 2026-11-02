\
<section class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h3 class="text-base font-semibold text-gray-900">Project files</h3>
            <p class="mt-1 text-sm text-gray-500">Files attached directly to this project.</p>
        </div>
        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700">{{ $project->attachments->count() }} files</span>
    </div>

    @can('create', [\App\Models\TaskAttachment::class, $project])
        <x-attachments.upload-form :action="route('projects.attachments.store', $project)" />
    @endcan

    <div class="mt-5">
        <x-attachments.file-list :attachments="$project->attachments" empty-message="No project files have been uploaded yet." />
    </div>
</section>
