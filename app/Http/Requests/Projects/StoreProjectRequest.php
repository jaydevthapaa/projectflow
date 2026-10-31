<?php

namespace App\Http\Requests\Projects;

use App\Enums\ProjectStatus;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', \App\Models\Project::class);
    }

    protected function prepareForValidation(): void
    {
        if (
            $this->user()?->hasRole('Manager')
            && ! $this->user()?->hasRole('Super Admin')
        ) {
            $this->merge([
                'manager_id' => $this->user()->getKey(),
            ]);
        }

        if (! $this->has('members')) {
            $this->merge(['members' => []]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'manager_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('is_active', true),
            ],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'members' => ['present', 'array'],
            'members.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where('is_active', true),
            ],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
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

            $startDate = $this->input('start_date');
            $endDate = $this->input('end_date');

            if ($startDate && $endDate && $endDate < $startDate) {
                $validator->errors()->add(
                    'end_date',
                    'The project end date must be on or after the start date.'
                );
            }

            $this->validateEmployeeMembers($validator);
        }];
    }

    private function validateEmployeeMembers(Validator $validator): void
    {
        $memberIds = collect($this->input('members', []))
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique();

        if ($memberIds->isEmpty()) {
            return;
        }

        $employees = User::query()
            ->whereIn('id', $memberIds)
            ->get()
            ->filter(fn (User $user) => $user->is_active && $user->hasRole('Employee'));

        if ($employees->count() !== $memberIds->count()) {
            $validator->errors()->add(
                'members',
                'Only active employees can be added as project members.'
            );
        }
    }
}
