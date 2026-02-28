<?php

namespace Database\Factories;

use App\Modules\School\ClassManagement\Models\Division;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Division>
 */
class DivisionFactory extends Factory
{
    protected $model = Division::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name  = $this->faker->unique()->randomElement([
            'Nursery', 'Pre-Primary', 'Primary', 'Junior Secondary', 'Senior Secondary', 'Advanced Level',
        ]);

        $words    = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY);
        $initials = implode('', array_map(fn ($w) => strtoupper($w[0]), $words));
        $code     = strlen($initials) >= 3
            ? substr($initials, 0, 3)
            : str_pad($initials, 3, strtoupper($words[count($words) - 1][0]));

        return [
            'name'        => $name,
            'code'        => $code,
            'description' => $this->faker->optional(0.6)->sentence(),
            'order'       => $this->faker->unique()->numberBetween(1, 50),
        ];
    }
}
