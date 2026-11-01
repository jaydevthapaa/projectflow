<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Http\Requests\Approvals\ApproveTaskSubmissionRequest;
use App\Http\Requests\Approvals\RequestTaskChangesRequest;
use App\Models\TaskSubmission;
use App\Services\ApprovalService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ApprovalController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', TaskSubmission::class);

        $user = request()->user();

        $query = TaskSubmission::query()
            ->whereDoesntHave('approvals')
            ->where(function ($submissions) use ($user): void {
                $submissions->whereNull('submitted_by')
                    ->orWhere('submitted_by', '!=', $user->getKey());
            })
            ->whereDoesntHave('task.assignees', fn ($assignees) => $assignees
                ->where('users.id', $user->getKey()))
            ->whereHas('task', function ($tasks) use ($user): void {
                $tasks->where('status', TaskStatus::UnderReview->value)
                    ->whereHas('project', function ($projects) use ($user): void {
                        if ($user->hasRole('Manager') && ! $user->hasRole('Super Admin')) {
                            $projects->where('manager_id', $user->getKey());
                        }
                    });
            })
            ->with([
                'task.project',
                'task.assignees',
                'submittedBy',
            ])
            ->orderBy('submitted_at')
            ->orderBy('id');

        $submissions = $query->paginate(15);

        return view('approvals.pending', compact('submissions'));
    }

    public function approve(
        ApproveTaskSubmissionRequest $request,
        TaskSubmission $submission,
        ApprovalService $approvalService
    ): RedirectResponse {
        $approvalService->approve(
            $submission,
            $request->user(),
            $request->validated('comment')
        );

        return redirect()
            ->route('approvals.pending')
            ->with('success', 'Submission approved. The task is now completed.');
    }

    public function requestChanges(
        RequestTaskChangesRequest $request,
        TaskSubmission $submission,
        ApprovalService $approvalService
    ): RedirectResponse {
        $approvalService->requestChanges(
            $submission,
            $request->user(),
            $request->validated('comment')
        );

        return redirect()
            ->route('approvals.pending')
            ->with('success', 'Changes requested. The task has been returned to the employee.');
    }
}
