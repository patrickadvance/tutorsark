<?php

namespace Database\Factories;

use App\Modules\School\FeesManagement\Models\FeeStructure;
use Illuminate\Database\Eloquent\Factories\Factory;

class FeeStructureFactory extends Factory
{
    protected $model = FeeStructure::class;

    public function definition(): array
    {
        return [
            'amount'      => $this->faker->randomFloat(2, 500, 50000),
            'description' => $this->faker->optional()->sentence(),
            'is_optional' => $this->faker->boolean(20),
        ];
    }
}
