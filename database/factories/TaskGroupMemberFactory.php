<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\TaskGroup;
use App\Models\TaskGroupMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskGroupMember>
 */
class TaskGroupMemberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_group_id' => TaskGroup::factory(),
            'learning_task_id' => fn (array $attributes) => TaskGroup::query()->whereKey($attributes['task_group_id'])->firstOrFail()->learning_task_id,
            'student_id' => Student::factory(),
        ];
    }
}
