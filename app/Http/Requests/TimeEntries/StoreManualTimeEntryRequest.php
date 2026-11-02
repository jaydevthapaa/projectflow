<?php

namespace App\Http\Requests\TimeEntries;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;

class StoreManualTimeEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $taskId = filter_var($this->input('task_id'), FILTER_VALIDATE_INT);
        if ($taskId === false || $taskId === null) {
            return false;
        }

        $task = Task::query()->find($taskId);

        return $task !== null
            && ($this->user()?->can('trackTime', $task) ?? false);
    }

    public function rules(): array
    {
        return [
            'task_id' => ['required', 'integer', 'exists:tasks,id'],
            'started_at' => ['required', 'date', 'before_or_equal:now'],
            'ended_at' => ['required', 'date', 'after:started_at', 'before_or_equal:now'],
            'break_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
