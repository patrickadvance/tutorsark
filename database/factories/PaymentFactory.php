<?php

namespace Database\Factories;

use App\Modules\School\PaymentManagement\Enums\PaymentStatus;
use App\Modules\School\PaymentManagement\Models\Payment;
use App\Models\User;
use App\Modules\School\FeesManagement\Enums\PaymentMethod;
use App\Modules\School\FeesManagement\Models\FeeInvoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'payable_type'     => FeeInvoice::class,
            'payable_id'       => FeeInvoice::factory(),
            'user_id'          => User::factory(),
            'amount'           => $this->faker->randomFloat(2, 500, 20000),
            'channel'          => $this->faker->randomElement(PaymentMethod::cases())->value,
            'paid_at'          => $this->faker->dateTimeBetween('-6 months', 'now'),
            'gateway'          => null,
            'gateway_data'     => null,
            'bank_account_id'  => null,
            'receipt_number'   => null,
            'reference_number' => $this->faker->optional(0.7)->bothify('TXN-####-????'),
            'recorded_by'      => null,
            'notes'            => $this->faker->optional(0.2)->sentence(),
            'status'           => PaymentStatus::Pending->value,
            'status_by'        => null,
            'status_at'        => now(),
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'         => PaymentStatus::Confirmed->value,
            'receipt_number' => $this->faker->bothify('RCP-####-????'),
        ]);
    }
}
