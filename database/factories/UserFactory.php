<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'student_id' => fake()->unique()->numerify('2023-#####'),
            'course' => fake()->randomElement(['BSIT', 'BSCS', 'BSEd', 'BSBA', 'BSHM']),
            'year_level' => (string) fake()->numberBetween(1, 4),
            'role' => UserRole::Voter,
            'is_active' => true,
            'must_change_password' => false,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => UserRole::Admin, 'student_id' => null, 'course' => null, 'year_level' => null]);
    }

    public function comelec(): static
    {
        return $this->state(fn () => ['role' => UserRole::Comelec, 'student_id' => null, 'course' => null, 'year_level' => null]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function mustChangePassword(): static
    {
        return $this->state(fn () => ['must_change_password' => true]);
    }
}
