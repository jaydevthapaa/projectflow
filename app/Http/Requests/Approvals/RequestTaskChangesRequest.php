<?php

namespace App\Http\Requests\Approvals;

use App\Models\TaskSubmission;
use Illuminate\Foundation\Http\FormRequest;

class RequestTaskChangesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $submission = $this->route('submission');

        return $submission instanceof TaskSubmission
            && $this->user()->can('review', $submission);
    }

    public function rules(): array
    {
        return [
            'comment' => ['required', 'string', 'min:3', 'max:10000'],
        ];
    }
}
