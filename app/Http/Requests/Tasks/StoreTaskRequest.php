<?php

namespace App\Http\Requests\Tasks;

use App\Enums\TaskPriority;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = Project::query()->find($this->input('project_id'));

        if ($project === null || ! $this->user()->can('create', [Task::class, $project])) {
            return false;
        }

        return ! $this->filled('assigned_employee_id')
            || $this->user()->can('assign tasks');
    }

    public function rules(): array
    {
        return [
            'project_id' => [
                'required',
                'integer',
                Rule::exists('projects', 'id')->whereNull('deleted_at'),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'assigned_employee_id' => ['nullable', 'integer', 'exists:users,id'],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'deadline' => ['nullable', 'date'],
            'estimated_hours' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $employeeId = $this->input('assigned_employee_id');
            if (! $employeeId) {
                return;
            }

            $project = Project::query()->find($this->input('project_id'));
            $employee = User::query()
                ->role('Employee')
                ->where('is_active', true)
                ->whereKey($employeeId)
                ->whereHas('projects', fn ($projects) => $projects
                    ->where('projects.id', $this->input('project_id')))
                ->first();

            if (! $project || ! $employee) {
                $validator->errors()->add(
                    'assigned_employee_id',
                    'The assignee must be an active Employee who belongs to the selected project.'
                );
            }
        });
    }
}
