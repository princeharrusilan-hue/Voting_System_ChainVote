<?php

namespace Database\Factories;

use App\Enums\ElectionStatus;
use App\Models\Election;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Election>
 */
class ElectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'Student Council Election '.fake()->unique()->numberBetween(2020, 2099),
            'description' => fake()->sentence(),
            'start_at' => now()->subDay(),
            'end_at' => now()->addDays(3),
            'status' => ElectionStatus::Draft,
            'live_results' => false,
            'background_theme' => 'minimal-light',
            'is_demo' => false,
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => ['status' => ElectionStatus::Active]);
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'status' => ElectionStatus::Closed,
            'start_at' => now()->subDays(5),
            'end_at' => now()->subDay(),
        ]);
    }
}
