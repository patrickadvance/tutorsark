<?php

namespace Database\Factories;

use App\Modules\School\StaffManagement\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<Department>
 */
class DepartmentFactory extends Factory
{
    protected $model = Department::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Mathematics', 'English', 'Science', 'Social Studies',
            'Physical Education', 'Arts', 'Technology', 'Languages',
            'Music', 'Administration', 'Finance', 'Counseling',
        ]);

        return [
            'name' => $name,
            'code' => strtoupper(substr(preg_replace('/[^A-Z]/i', '', $name), 0, 3)),
            'description' => fake()->optional()->sentence(),
            'status' => 'active',
        ];
    }
}
