<?php

namespace Database\Factories;

use App\Enums\ModuleEnum;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Module>
 */
class ModuleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $name = Arr::random(ModuleEnum::toArray()),
            'description' => $this->faker->sentence(),
            'slug' => Str::slug($name),
            'parent_id' => null,
            'context' => null,
            'active' => $this->faker->boolean(80),
        ];
    }
}
