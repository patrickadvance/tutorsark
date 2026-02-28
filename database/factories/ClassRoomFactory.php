<?php

namespace Database\Factories;

use App\Modules\School\ClassManagement\Models\ClassRoom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassRoom>
 */
class ClassRoomFactory extends Factory
{
    protected $model = ClassRoom::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = $this->faker->unique()->numberBetween(1, 999);

        return [
            'name'        => 'Room ' . $number,
            'code'        => 'R' . str_pad((string) $number, 3, '0', STR_PAD_LEFT),
            'description' => $this->faker->optional(0.5)->sentence(),
            'location'    => $this->faker->optional(0.7)->randomElement([
                'Block A', 'Block B', 'Block C', 'Main Building', 'Science Wing', 'Arts Block', 'Annex',
            ]),
            'capacity' => $this->faker->numberBetween(20, 50),
        ];
    }
}
