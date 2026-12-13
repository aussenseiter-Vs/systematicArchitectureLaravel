<?php

namespace Database\Factories;

use App\Models\ScheduleEntry;
use App\Models\TeachingAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleEntry>
 */
class ScheduleEntryFactory extends Factory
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
            'weekday' => fake()->numberBetween(1, 6),
            'period_start' => 1,
            'period_count' => 1,
            'starts_at' => '06:30:00',
            'ends_at' => '07:15:00',
            'room' => fake()->optional()->bothify('Ruang ##'),
        ];
    }
}
