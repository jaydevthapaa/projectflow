<?php

namespace App\Http\Requests\Tasks;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreTaskCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task
            && $this->user()->can('comment', $task);
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:1', 'max:5000'],
        ];
    }

    /**
     * Email-shaped tokens used as mentions must have exactly one leading @.
     * Ordinary comments without mentions are still allowed.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $body = $this->input('body');

            if (! is_string($body)) {
                return;
            }

            preg_match_all(
                '/(?<![A-Z0-9._%+\-@])(@{0,2})[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
                $body,
                $matches,
                PREG_SET_ORDER
            );

            foreach ($matches as $match) {
                if (($match[1] ?? '') !== '@') {
                    $validator->errors()->add(
                        'body',
                        'To mention a project member, start the email address with a single @. Example: @employee@example.com.'
                    );

                    return;
                }
            }
        }];
    }
}
