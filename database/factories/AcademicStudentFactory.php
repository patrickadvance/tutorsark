<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\StudentManagement\Enums\EnrollmentStatus;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicStudent>
 */
class AcademicStudentFactory extends Factory
{
    protected $model = AcademicStudent::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'academic_class_id' => AcademicClass::factory(),
            'user_id' => User::factory(),
            'status' => EnrollmentStatus::ENROLLED->value,
            'enrolled_at' => now()->toDateString(),
        ];
    }
}
