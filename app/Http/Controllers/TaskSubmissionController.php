<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tasks\StoreTaskSubmissionRequest;
use App\Models\Task;
use App\Services\SubmissionService;
use Illuminate\Http\RedirectResponse;

class TaskSubmissionController extends Controller
{
    public function store(
        StoreTaskSubmissionRequest $request,
        Task $task,
        SubmissionService $submissionService
    ): RedirectResponse {
        $submissionService->submit(
            $task,
            $request->user(),
            $request->validated('notes')
        );

        return redirect()
            ->to(route('tasks.show', $task).'#review-timeline')
            ->with('success', 'Your work has been submitted for review.');
    }
}
