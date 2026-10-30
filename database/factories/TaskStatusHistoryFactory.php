<?php

namespace Database\Factories;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TaskStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskStatusHistory>
 */
class TaskStatusHistoryFactory extends Factory
{
    protected $model = TaskStatusHistory::class;

    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'changed_by' => User::factory(),
            'from_status' => TaskStatus::Backlog->value,
            'to_status' => TaskStatus::Assigned->value,
        ];
    }

    public function initial(): static
    {
        return $this->state(fn(array $attributes) => [
            'from_status' => null,
            'to_status' => TaskStatus::Backlog->value,
        ]);
    }

    public function transition(
        ?TaskStatus $from,
        TaskStatus $to
    ): static {
        return $this->state(fn(array $attributes) => [
            'from_status' => $from?->value,
            'to_status' => $to->value,
        ]);
    }
}
