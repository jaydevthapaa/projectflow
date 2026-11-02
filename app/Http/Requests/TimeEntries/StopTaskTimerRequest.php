<?php

namespace App\Http\Requests\TimeEntries;

use Illuminate\Foundation\Http\FormRequest;

class StopTaskTimerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('stop', $this->route('timeEntry')) ?? false;
    }

    public function rules(): array
    {
        return [
            'break_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
