<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\School\HostelManagement\Enums\HostelAllocationStatus;
use App\Modules\School\HostelManagement\Models\HostelAllocation;
use App\Modules\School\HostelManagement\Models\HostelRoom;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HostelAllocation>
 */
class HostelAllocationFactory extends Factory
{
    protected $model = HostelAllocation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'hostel_room_id' => HostelRoom::factory(),
            'user_id' => User::factory(),
            'academic_session_id' => AcademicSession::factory(),
            'term_id' => null,
            'bed_number' => $this->faker->optional(0.6)->bothify('Bed ##'),
            'allocated_by' => null,
            'allocated_at' => now(),
            'checked_out_at' => null,
            'notes' => $this->faker->optional(0.3)->sentence(),
            'status' => HostelAllocationStatus::ACTIVE->value,
        ];
    }
}
