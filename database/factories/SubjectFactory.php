<?php

namespace Database\Factories;

use App\Modules\School\SubjectManagement\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
{
    protected $model = Subject::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Mathematics', 'English Language', 'Basic Science', 'Civic Education', 'Agricultural Science', 'Computer Studies', 'Yoruba', 'Igbo', 'Hausa', 'French']).' '.fake()->unique()->numberBetween(1, 9999),
            'code' => strtoupper(fake()->unique()->bothify('???###')),
        ];
    }
}
