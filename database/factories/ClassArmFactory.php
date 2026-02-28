<?php

namespace Database\Factories;

use App\Modules\School\ClassManagement\Models\ClassArm;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassArm>
 */
class ClassArmFactory extends Factory
{
    protected $model = ClassArm::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->unique()->randomElement([
            'A', 'B', 'C', 'D', 'E', 'Gold', 'Silver', 'Bronze', 'Blue', 'Red', 'Green', 'White',
        ]);

        return [
            'school_class_id' => SchoolClass::factory(),
            'class_room_id'   => null,
            'name'            => $name,
            'code'            => 'ARM-' . strtoupper(substr($name, 0, 1)),  // overwritten in afterCreating
            'description'     => $this->faker->optional(0.4)->sentence(),
        ];
    }

    /**
     * After creating, regenerate the code from the actual school class + arm name.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (ClassArm $arm) {
            $arm->loadMissing('schoolClass');

            if ($arm->schoolClass?->code) {
                $arm->updateQuietly([
                    'code' => ClassArm::generateCode($arm->schoolClass, $arm->name),
                ]);
            }
        });
    }
}
