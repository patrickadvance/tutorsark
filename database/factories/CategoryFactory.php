<?php

namespace Database\Factories;

use App\Enums\CategoryEnum;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $name = Arr::random(CategoryEnum::toArray()),
            'description' => $this->faker->sentence(),
            'slug' => Str::slug($name),
            'parent_id' => null,
            'context' => null,
            'active' => $this->faker->boolean(80),
        ];
    }
}
