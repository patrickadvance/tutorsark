<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\School\UserManagement\Models\UserInvitation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Modules\School\UserManagement\Models\UserInvitation>
 */
class UserInvitationFactory extends Factory
{
    protected $model = UserInvitation::class;

    /**
     * Define the model's default state (pending invitation).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid'       => Str::uuid()->toString(),
            'email'      => fake()->unique()->safeEmail(),
            'name'       => fake()->name(),
            'token'      => Str::random(64),
            'status'     => 'pending',
            'invited_by' => User::factory(),
            'message'    => fake()->optional(0.4)->sentence(),
            'expires_at' => now()->addDays(7),
            'status_at'  => null,
            'status_by'  => null,
        ];
    }

    /**
     * Pending invitation (default).
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'     => 'pending',
            'expires_at' => now()->addDays(7),
            'status_at'  => null,
            'status_by'  => null,
        ]);
    }

    /**
     * Accepted invitation.
     */
    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'    => 'accepted',
            'status_at' => now(),
            'status_by' => $attributes['invited_by'] ?? null, // invitee = same user for testing
        ]);
    }

    /**
     * Declined invitation.
     */
    public function declined(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'    => 'declined',
            'status_at' => now(),
            'status_by' => null, // anonymous decline
        ]);
    }

    /**
     * Cancelled invitation.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'    => 'cancelled',
            'status_at' => now(),
            'status_by' => $attributes['invited_by'] ?? null, // admin who cancelled
        ]);
    }

    /**
     * Expired invitation (pending but past expiry).
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'     => 'pending',
            'expires_at' => now()->subDay(),
            'status_at'  => null,
            'status_by'  => null,
        ]);
    }
}
