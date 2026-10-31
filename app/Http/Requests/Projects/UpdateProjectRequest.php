<?php

namespace App\Http\Requests\Projects;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && Gate::allows('update', $project);
    }

    public function rules(): array
    {
        $isSuperAdmin = $this->user()?->hasRole('Super Admin') ?? false;

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'manager_id' => [
                Rule::prohibitedIf(! $isSuperAdmin),
                Rule::requiredIf($isSuperAdmin),
                'integer',
                Rule::exists('users', 'id')->where('is_active', true),
            ],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $project = $this->route('project');
            $managerId = $this->input('manager_id');

            if ($managerId && ! $validator->errors()->has('manager_id')) {
                $manager = User::query()->find($managerId);

                if (! $manager || ! $manager->hasRole('Manager')) {
                    $validator->errors()->add(
                        'manager_id',
                        'The selected project manager must have the Manager role.'
                    );
                }
            }

            $startDate = $this->input(
                'start_date',
                $project?->start_date?->toDateString()
            );
            $endDate = $this->input(
                'end_date',
                $project?->end_date?->toDateString()
            );

            if ($startDate && $endDate && $endDate < $startDate) {
                $validator->errors()->add(
                    'end_date',
                    'The project end date must be on or after the start date.'
                );
            }
        }];
    }
}
