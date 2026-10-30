<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskAssignee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskAssignee>
 */
class TaskAssigneeFactory extends Factory
{
    protected $model = TaskAssignee::class;

    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'user_id' => User::factory(),
            'assigned_by' => null,
        ];
    }

    public function assignedBy(User $user): static
    {
        return $this->state(fn(array $attributes) => [
            'assigned_by' => $user->id,
        ]);
    }
}
