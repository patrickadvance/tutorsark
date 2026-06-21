<?php

namespace Database\Factories;

use App\Modules\School\HostelManagement\Enums\HostelRoomStatus;
use App\Modules\School\HostelManagement\Models\Hostel;
use App\Modules\School\HostelManagement\Models\HostelRoom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HostelRoom>
 */
class HostelRoomFactory extends Factory
{
    protected $model = HostelRoom::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'hostel_id' => Hostel::factory(),
            'room_number' => 'R-'.$this->faker->unique()->numberBetween(100, 999),
            'floor' => $this->faker->optional(0.7)->randomElement(['Ground Floor', '1st Floor', '2nd Floor', '3rd Floor']),
            'capacity' => $this->faker->numberBetween(2, 6),
            'room_type' => $this->faker->randomElement(['dormitory', 'single', 'shared']),
            'status' => HostelRoomStatus::ACTIVE->value,
        ];
    }
}
