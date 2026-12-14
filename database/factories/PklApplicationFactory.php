<?php

namespace Database\Factories;

use App\Models\PklApplication;
use App\Models\PklPartner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PklApplication>
 */
class PklApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pkl_partner_id' => PklPartner::factory(),
            'applicant_name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'class_name' => fake()->randomElement(['X RPL 1', 'XI RPL 1', 'XII RPL 1']),
            'note' => fake()->optional()->sentence(),
            'status' => 'pending',
        ];
    }
}
