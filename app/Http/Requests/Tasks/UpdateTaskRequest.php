<?php

namespace App\Http\Requests\Tasks;

use App\Enums\TaskPriority;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        if (! $task instanceof Task || ! $this->user()->can('update', $task)) {
            return false;
        }

        if (! array_key_exists('assigned_employee_id', $this->all())) {
            return true;
        }

        $currentAssigneeIds = $task->assignees()
            ->pluck('users.id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();
        $requestedAssigneeIds = $this->input('assigned_employee_id')
            ? [(int) $this->input('assigned_employee_id')]
            : [];

        sort($requestedAssigneeIds);

        return $currentAssigneeIds === $requestedAssigneeIds
            || $this->user()->can('assign', $task);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'assigned_employee_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'deadline' => ['nullable', 'date'],
            'estimated_hours' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! array_key_exists('assigned_employee_id', $this->all())) {
                return;
            }

            $employeeId = $this->input('assigned_employee_id');
            $task = $this->route('task');
            $project = $task instanceof Task ? $task->project : null;

            if (! $employeeId) {
                return;
            }

            // Keeping the existing assignee is valid even if that account was
            // subsequently deactivated or removed from project membership.
            if (
                $task instanceof Task
                && $task->assignees()->whereKey($employeeId)->exists()
            ) {
                return;
            }

            $employee = User::query()
                ->role('Employee')
                ->where('is_active', true)
                ->whereKey($employeeId)
                ->whereHas('projects', fn ($projects) => $projects
                    ->where('projects.id', $project?->getKey()))
                ->first();

            if (! $employee) {
                $validator->errors()->add(
                    'assigned_employee_id',
                    'The assignee must be an active Employee who belongs to this project.'
                );
            }
        });
    }
}
