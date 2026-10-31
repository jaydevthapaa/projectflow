<?php

namespace App\Http\Requests\Projects;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProjectMembersRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && Gate::allows('manageMembers', $project);
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('members')) {
            $this->merge(['members' => []]);
        }
    }

    public function rules(): array
    {
        return [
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
        }];
    }
}
