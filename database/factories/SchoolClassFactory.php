<?php

namespace Database\Factories;

use App\Modules\School\ClassManagement\Models\Division;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolClass>
 */
class SchoolClassFactory extends Factory
{
    protected $model = SchoolClass::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $level = $this->faker->numberBetween(1, 9);

        return [
            'division_id' => Division::factory(),
            'name'        => 'Class ' . $level,
            'code'        => 'CLS-' . $level,  // overwritten in afterCreating
            'description' => $this->faker->optional(0.5)->sentence(),
            'level'       => $level,
        ];
    }

    /**
     * After creating, regenerate the code from the actual division + level.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (SchoolClass $schoolClass) {
            $schoolClass->loadMissing('division');

            if ($schoolClass->division?->code) {
                $schoolClass->updateQuietly([
                    'code' => SchoolClass::generateCode($schoolClass->division, $schoolClass->level),
                ]);
            }
        });
    }
}
