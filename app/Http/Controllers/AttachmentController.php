<?php

namespace App\Http\Controllers;

use App\Http\Requests\Attachments\StoreAttachmentRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Models\TaskSubmission;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function storeForProject(StoreAttachmentRequest $request, Project $project, AttachmentService $service): RedirectResponse
    {
        return $this->store($request, $project, $service, 'Files uploaded to the project.');
    }

    public function storeForTask(StoreAttachmentRequest $request, Task $task, AttachmentService $service): RedirectResponse
    {
        return $this->store($request, $task, $service, 'Files uploaded to the task.');
    }

    public function storeForComment(StoreAttachmentRequest $request, TaskComment $comment, AttachmentService $service): RedirectResponse
    {
        return $this->store($request, $comment, $service, 'Files uploaded to the comment.');
    }

    public function storeForSubmission(StoreAttachmentRequest $request, TaskSubmission $submission, AttachmentService $service): RedirectResponse
    {
        return $this->store($request, $submission, $service, 'Files uploaded to the submission.');
    }

    public function download(TaskAttachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $attachment);

        // All active downloads must come from the private disk. Legacy public
        // files are moved with the attachments:secure-legacy command.
        abort_unless($attachment->disk === 'private', 404);

        $disk = Storage::disk('private');
        abort_unless($disk->exists($attachment->path), 404);

        return $disk->download(
            $attachment->path,
            $attachment->original_name ?: basename($attachment->path),
            ['Content-Type' => $attachment->mime_type ?: 'application/octet-stream']
        );
    }

    public function destroy(TaskAttachment $attachment, AttachmentService $service): RedirectResponse
    {
        Gate::authorize('delete', $attachment);

        $service->delete($attachment);

        return back()->with('success', 'Attachment deleted successfully.');
    }

    private function store(
        StoreAttachmentRequest $request,
        Project|Task|TaskComment|TaskSubmission $attachable,
        AttachmentService $service,
        string $message
    ): RedirectResponse {
        $service->upload($attachable, $request->file('files', []), $request->user());

        return back()->with('success', $message);
    }
}
