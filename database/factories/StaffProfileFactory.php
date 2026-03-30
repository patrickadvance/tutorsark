<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\School\StaffManagement\Enums\EmploymentType;
use App\Modules\School\StaffManagement\Enums\StaffProfileStatus;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<StaffProfile>
 */
class StaffProfileFactory extends Factory
{
    protected $model = StaffProfile::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $dateEmployed = fake()->dateTimeBetween('-5 years', '-1 month');

        return [
            'user_id' => User::factory(),
            'staff_number' => strtoupper(fake()->bothify('STF-####')),
            'employment_type' => fake()->randomElement(EmploymentType::values()),
            'status' => StaffProfileStatus::ACTIVE->value,
            'date_employed' => $dateEmployed,
            'probation_ends_at' => fake()->optional(0.5)->dateTimeBetween($dateEmployed, 'now'),
            'notes' => fake()->optional(0.3)->sentence(),
        ];
    }

    /**
     * Set the staff as on leave.
     */
    public function onLeave(): static
    {
        return $this->state(fn () => [
            'status' => StaffProfileStatus::ON_LEAVE->value,
            'status_at' => now(),
        ]);
    }

    /**
     * Set the staff as terminated.
     */
    public function terminated(): static
    {
        return $this->state(fn () => [
            'status' => StaffProfileStatus::TERMINATED->value,
            'status_at' => now(),
        ]);
    }
}
