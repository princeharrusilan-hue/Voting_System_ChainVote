<?php

namespace Database\Factories;

use App\Models\Election;
use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Position>
 */
class PositionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'election_id' => Election::factory(),
            'title' => fake()->unique()->randomElement(['President', 'Vice President', 'Secretary', 'Treasurer', 'Auditor', 'PRO']).' '.fake()->unique()->numberBetween(1, 9999),
            'sort_order' => 0,
            'allow_abstain' => true,
        ];
    }
}
