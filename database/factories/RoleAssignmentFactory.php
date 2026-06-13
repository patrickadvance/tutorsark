<?php

namespace Database\Factories;

use App\Modules\School\StaffManagement\Enums\RoleAssignmentStatus;
use App\Modules\School\StaffManagement\Models\RoleAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoleAssignment>
 */
class RoleAssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'is_active' => true,
            'status' => RoleAssignmentStatus::ACTIVE,
            'status_at' => now(),
            'start_at' => now()->toDateString(),
            'end_at' => null,
        ];
    }

    /**
     * Mark the assignment as terminated.
     */
    public function terminated(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
            'status' => RoleAssignmentStatus::REVOKED,
            'status_at' => now(),
            'end_at' => now()->toDateString(),
        ]);
    }
}
