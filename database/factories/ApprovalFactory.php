<?php

namespace Database\Factories;

use App\Enums\ApprovalDecision;
use App\Models\Approval;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Approval>
 */
class ApprovalFactory extends Factory
{
    protected $model = Approval::class;

    public function definition(): array
    {
        return [
            'task_submission_id' => TaskSubmission::factory(),
            'reviewer_id' => User::factory(),
            'decision' => fake()->randomElement([
                ApprovalDecision::Approved,
                ApprovalDecision::ChangesRequested,
            ]),
            'reviewed_at' => now(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn(array $attributes) => [
            'decision' => ApprovalDecision::Approved,
        ]);
    }

    public function changesRequested(): static
    {
        return $this->state(fn(array $attributes) => [
            'decision' => ApprovalDecision::ChangesRequested,
        ]);
    }
}
