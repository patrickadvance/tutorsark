<?php

namespace Database\Factories;

use App\Enums\RoleGrantMode;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->word(),
            'guard_name' => 'web',
            'description' => $this->faker->sentence(),
            'school_id' => null,
            'grant_mode' => RoleGrantMode::Direct,
        ];
    }

    public function appointment(): static
    {
        return $this->state(fn (array $attributes) => [
            'grant_mode' => RoleGrantMode::Appointment,
        ]);
    }

    public function hybrid(): static
    {
        return $this->state(fn (array $attributes) => [
            'grant_mode' => RoleGrantMode::Hybrid,
        ]);
    }
}
