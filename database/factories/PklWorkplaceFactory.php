<?php

namespace Database\Factories;

use App\Models\PklWorkplace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PklWorkplace>
 */
class PklWorkplaceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'address' => fake()->address(),
            'industry' => fake()->jobTitle(),
            'contact_name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'maximum_capacity' => fake()->optional()->numberBetween(1, 100),
        ];
    }
}
