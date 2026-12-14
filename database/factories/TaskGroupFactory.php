<?php

namespace Database\Factories;

use App\Models\LearningTask;
use App\Models\Student;
use App\Models\TaskGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskGroup>
 */
class TaskGroupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'learning_task_id' => LearningTask::factory()->state(['is_group' => true]),
            'leader_id' => Student::factory(),
            'name' => fake()->words(2, true),
        ];
    }
}
