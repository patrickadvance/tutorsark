<?php

namespace Database\Factories;

use App\Modules\School\HostelManagement\Enums\HostelGender;
use App\Modules\School\HostelManagement\Enums\HostelStatus;
use App\Modules\School\HostelManagement\Models\Hostel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Hostel>
 */
class HostelFactory extends Factory
{
    protected $model = Hostel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->unique()->randomElement([
            'Block A Hostel', 'Block B Hostel', 'Block C Hostel', 'North Wing Hostel', 'South Wing Hostel',
        ]).' '.$this->faker->unique()->numberBetween(1, 1000);

        return [
            'name' => $name,
            'code' => 'HST-'.$this->faker->unique()->numberBetween(100, 999),
            'gender' => $this->faker->randomElement(HostelGender::values()),
            'capacity' => $this->faker->numberBetween(20, 100),
            'location' => $this->faker->optional(0.7)->randomElement(['North Campus', 'South Campus', 'Main Campus']),
            'description' => $this->faker->optional(0.5)->sentence(),
            'status' => HostelStatus::ACTIVE->value,
        ];
    }
}
