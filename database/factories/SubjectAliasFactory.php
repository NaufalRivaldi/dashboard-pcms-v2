<?php

namespace Database\Factories;

use App\Models\Subject;
use App\Models\SubjectAlias;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubjectAlias>
 */
class SubjectAliasFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject_id' => Subject::factory(),
            'name' => fake()->unique()->bothify('ALIAS ####'),
        ];
    }
}
