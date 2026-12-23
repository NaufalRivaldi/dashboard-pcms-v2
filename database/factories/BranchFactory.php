<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Region;
use App\Models\SubRegion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('B###'),
            'name' => fake()->city(),
            'region_id' => Region::factory(),
            'sub_region_id' => SubRegion::factory(),
            'owner_id' => null,
            'latitude' => fake()->latitude(-10, 5),
            'longitude' => fake()->longitude(95, 141),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
