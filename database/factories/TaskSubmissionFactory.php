<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskSubmission>
 */
class TaskSubmissionFactory extends Factory
{
    protected $model = TaskSubmission::class;

    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'submitted_by' => User::factory(),
            'notes' => fake()->optional()->paragraph(),
            'submitted_at' => now(),
        ];
    }
}
