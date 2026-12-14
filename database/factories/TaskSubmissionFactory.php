<?php

namespace Database\Factories;

use App\Models\LearningTask;
use App\Models\Student;
use App\Models\TaskSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskSubmission>
 */
class TaskSubmissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'learning_task_id' => LearningTask::factory(),
            'student_id' => Student::factory(),
            'answer' => fake()->paragraph(),
            'submitted_at' => now(),
            'revision' => 1,
        ];
    }
}
