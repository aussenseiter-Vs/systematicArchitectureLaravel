<?php

namespace Database\Factories;

use App\Models\AttendanceSession;
use App\Models\TeachingAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceSession>
 */
class AttendanceSessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teaching_assignment_id' => TeachingAssignment::factory(),
            'date' => today()->toDateString(),
            'opened_at' => now(),
            'closes_at' => now()->addHour(),
            'closed_at' => null,
        ];
    }
}
