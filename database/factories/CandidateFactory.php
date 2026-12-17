<?php

namespace Database\Factories;

use App\Models\Candidate;
use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Candidate>
 */
class CandidateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'position_id' => Position::factory(),
            'ballot_number' => fake()->unique()->numberBetween(1, 60000),
            'name' => fake()->name(),
            'course' => 'BSIT',
            'year_level' => '3',
        ];
    }
}
