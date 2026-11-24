<?php

namespace Database\Factories;

use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ClassManagement\Models\ClassArm;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicClass>
 */
class AcademicClassFactory extends Factory
{
    protected $model = AcademicClass::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'academic_session_id' => AcademicSession::factory(),
            'class_arm_id' => ClassArm::factory(),
            'school_class_id' => fn (array $attributes) => ClassArm::query()->whereKey($attributes['class_arm_id'])->value('school_class_id'),
            'name' => 'Class '.fake()->unique()->bothify('##??'),
        ];
    }
}
