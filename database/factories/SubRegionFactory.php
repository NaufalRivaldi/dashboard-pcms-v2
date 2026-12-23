<?php

namespace Database\Factories;

use App\Models\SubRegion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubRegion>
 */
class SubRegionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('S###'),
            'name' => fake()->city(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
