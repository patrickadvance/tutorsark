<?php

namespace Database\Factories;

use App\Modules\School\ResultManagement\Models\GradingScale;
use App\Modules\School\ResultManagement\Models\GradingSystem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradingScale>
 */
class GradingScaleFactory extends Factory
{
    protected $model = GradingScale::class;

    public function definition(): array
    {
        $min = fake()->numberBetween(0, 89);

        return [
            'grading_system_id' => GradingSystem::factory(),
            'grade'             => fake()->unique()->regexify('[A-F][1-9]?'),
            'min_score'         => $min,
            'max_score'         => fake()->numberBetween($min + 1, 100),
            'grade_point'       => null,
            'remark'            => fake()->optional(0.8)->randomElement([
                'Excellent', 'Very Good', 'Good', 'Credit', 'Pass', 'Fail',
            ]),
        ];
    }
}
