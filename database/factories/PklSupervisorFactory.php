<?php

namespace Database\Factories;

use App\Models\PklSupervisor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PklSupervisor>
 */
class PklSupervisorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_number' => fake()->unique()->numerify('##########'),
            'name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->safeEmail(),
        ];
    }
}
