<?php

namespace Database\Factories;

use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ResultManagement\Models\ScoreType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScoreType>
 */
class ScoreTypeFactory extends Factory
{
    protected $model = ScoreType::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'academic_class_id' => AcademicClass::factory(),
            'name' => 'Continuous Assessment',
            'code' => strtoupper(fake()->unique()->bothify('CA##')),
            'max_score' => 40,
        ];
    }
}
