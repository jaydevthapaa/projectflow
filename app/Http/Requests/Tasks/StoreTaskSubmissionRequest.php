<?php

namespace App\Http\Requests\Tasks;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;

class StoreTaskSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task
            && $this->user()->can('submit', $task);
    }

    public function rules(): array
    {
        return [
            'notes' => ['required', 'string', 'min:3', 'max:10000'],
        ];
    }
}
