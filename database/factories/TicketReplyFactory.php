<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Universal\SupportManagement\Models\SupportTicket;
use App\Modules\Universal\SupportManagement\Models\TicketReply;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketReply>
 */
class TicketReplyFactory extends Factory
{
    protected $model = TicketReply::class;

    public function definition(): array
    {
        return [
            'ticket_id'   => SupportTicket::factory(),
            'user_id'     => User::factory(),
            'body'        => fake()->paragraph(2),
            'is_internal' => false,
        ];
    }
}

