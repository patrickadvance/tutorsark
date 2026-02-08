<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Review>
 */
class ReviewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $reviewable = User::class;

        return [
            'reviewable_type' => $reviewable,
            'reviewable_id' => $reviewable::factory()->create(),
            'reviewer_id' => User::factory()->create(),
            'rating' => Arr::random([0, 1, 2, 3, 4, 5]),
            'message' => $this->faker->paragraph(),
        ];
    }
}
