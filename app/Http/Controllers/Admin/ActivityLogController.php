<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\Department;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Models\TaskSubmission;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class ActivityLogController extends Controller
{
    private const ENTITY_TYPES = [
        'user' => User::class,
        'department' => Department::class,
        'project' => Project::class,
        'task' => Task::class,
        'submission' => TaskSubmission::class,
        'approval' => Approval::class,
        'comment' => TaskComment::class,
        'attachment' => TaskAttachment::class,
        'time_entry' => TimeEntry::class,
        'login' => User::class,
    ];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ActivityLog::class);

        $filters = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'entity_type' => ['nullable', Rule::in(array_keys(self::ENTITY_TYPES))],
            'action' => ['nullable', 'string', 'max:120'],
            'from_date' => ['nullable', 'date'],
            'to_date' => [
                'nullable',
                'date',
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    $fromDate = $request->input('from_date');
                    if (filled($fromDate) && filled($value) && $value < $fromDate) {
                        $fail('The end date must be on or after the start date.');
                    }
                },
            ],
        ]);

        $query = ActivityLog::query()
            ->with(['user', 'subject'])
            ->when($filters['user_id'] ?? null, fn ($builder, $id) => $builder->where('user_id', $id))
            ->when($filters['action'] ?? null, fn ($builder, $action) => $builder->where('action', $action))
            ->when($filters['from_date'] ?? null, fn ($builder, $date) => $builder->whereDate('created_at', '>=', $date))
            ->when($filters['to_date'] ?? null, fn ($builder, $date) => $builder->whereDate('created_at', '<=', $date));

        if (($filters['entity_type'] ?? null) === 'login') {
            $query->where('subject_type', (new User())->getMorphClass())
                ->where('action', 'auth.login');
        } elseif (($filters['entity_type'] ?? null) !== null) {
            $model = self::ENTITY_TYPES[$filters['entity_type']];
            $query->where('subject_type', (new $model())->getMorphClass());
        }

        $logs = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $users = User::query()->orderBy('name')->get(['id', 'name', 'email']);
        $actions = ActivityLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');
        $entityTypes = [
            'user' => 'Users',
            'department' => 'Departments',
            'project' => 'Projects',
            'task' => 'Tasks',
            'submission' => 'Submissions',
            'approval' => 'Approvals',
            'comment' => 'Comments',
            'attachment' => 'Attachments',
            'time_entry' => 'Time entries',
            'login' => 'Logins',
        ];

        return view('admin.activity-logs.index', compact(
            'logs',
            'users',
            'actions',
            'entityTypes',
            'filters'
        ));
    }
}
