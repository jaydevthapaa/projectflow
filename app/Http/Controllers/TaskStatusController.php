<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Exceptions\InvalidTaskStatusTransition;
use App\Http\Requests\Tasks\ChangeTaskStatusRequest;
use App\Models\Task;
use App\Services\TaskStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TaskStatusController extends Controller
{
    public function update(
        ChangeTaskStatusRequest $request,
        Task $task,
        TaskStatusService $statusService
    ): RedirectResponse {
        $newStatus = TaskStatus::from($request->validated('status'));

        Gate::authorize('changeStatus', [$task, $newStatus]);

        try {
            $statusService->changeStatus($task, $newStatus, $request->user());
        } catch (InvalidTaskStatusTransition $exception) {
            throw ValidationException::withMessages([
                'status' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('tasks.show', $task)
            ->with('success', 'Task status updated successfully.');
    }
}
