<?php

namespace Database\Factories;

use App\Models\AttendanceRecord;
use App\Models\Student;
use App\Models\TeachingAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceRecord>
 */
class AttendanceRecordFactory extends Factory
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
            'student_id' => Student::factory(),
            'attendance_date' => fake()->date(),
            'status' => fake()->randomElement(['Hadir', 'Izin', 'Sakit', 'Alpa']),
            'note' => fake()->optional()->sentence(),
        ];
    }
}
