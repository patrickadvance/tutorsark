<?php

namespace Database\Factories;

use App\Modules\School\FeesManagement\Models\FeeType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeType>
 */
class FeeTypeFactory extends Factory
{
    protected $model = FeeType::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->randomElement([
            'School Fees', 'PTA Levy', 'Examination Fee', 'Bus Fee',
            'Library Fee', 'Uniform Fee', 'Lab Fee', 'Boarding Fee',
        ]);

        return [
            'name'        => $name,
            'code'        => strtoupper(preg_replace('/[^A-Z0-9]/i', '_', $name)),
            'description' => $this->faker->optional()->sentence(),
            'is_active'   => true,
        ];
    }
}
