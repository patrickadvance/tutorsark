<?php

namespace Database\Factories;

use App\Modules\School\ResultManagement\Models\GradingSystem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradingSystem>
 */
class GradingSystemFactory extends Factory
{
    protected $model = GradingSystem::class;

    public function definition(): array
    {
        return [
            'name'        => fake()->unique()->randomElement([
                'WAEC Standard', 'NECO Scale', 'A-F Letter Grade',
                '5-Point GPA', 'Percentage Scale', 'Primary School Scale',
            ]),
            'description' => fake()->optional(0.7)->sentence(),
            'is_active'   => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
