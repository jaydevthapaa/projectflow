<?php

namespace App\Http\Requests\TimeEntries;

use Illuminate\Foundation\Http\FormRequest;

class StartTaskTimerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('trackTime', $this->route('task')) ?? false;
    }

    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:2000'],
            'return_to' => ['nullable', 'in:my-time'],
        ];
    }
}
