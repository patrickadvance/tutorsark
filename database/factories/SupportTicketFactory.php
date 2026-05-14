<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Universal\SupportManagement\Enums\SupportTicketPriority;
use App\Modules\Universal\SupportManagement\Enums\SupportTicketStatus;
use App\Modules\Universal\SupportManagement\Models\SupportTicket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupportTicket>
 */
class SupportTicketFactory extends Factory
{
    protected $model = SupportTicket::class;

    public function definition(): array
    {
        $priority = fake()->randomElement(SupportTicketPriority::cases());

        return [
            'submitter_id' => User::factory(),
            'title'        => fake()->sentence(6),
            'description'  => fake()->paragraph(3),
            'priority'     => $priority->value,
            'status'       => SupportTicketStatus::OPEN->value,
            'due_at'       => now()->addHours($priority->slaHours()),
        ];
    }
}

