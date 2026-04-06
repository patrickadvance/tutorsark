<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\School\FeesManagement\Enums\PaymentMethod;
use App\Modules\School\FeesManagement\Models\FeeInvoice;
use App\Modules\School\FeesManagement\Models\FeePayment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<FeePayment>
 */
class FeePaymentFactory extends Factory
{
    protected $model = FeePayment::class;

    public function definition(): array
    {
        return [
            'fee_invoice_id'   => FeeInvoice::factory(),
            'user_id'          => User::factory(),
            'amount'           => $this->faker->randomFloat(2, 500, 20000),
            'payment_method'   => $this->faker->randomElement(PaymentMethod::cases())->value,
            'payment_date'     => $this->faker->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'reference_number' => $this->faker->optional(0.6)->bothify('TXN-####-????'),
            'received_by'      => null,
            'recorded_by'      => null,
            'notes'            => $this->faker->optional(0.2)->sentence(),
            'refunded_amount'  => 0,
            'refunded_at'      => null,
            'refunded_by'      => null,
            'refund_reason'    => null,
        ];
    }

    /** State: payment has been fully refunded. */
    public function refunded(): static
    {
        return $this->state(fn (array $attributes) => [
            'refunded_amount' => $attributes['amount'],
            'refunded_at'     => Carbon::now()->subDays($this->faker->numberBetween(1, 30)),
            'refunded_by'     => User::factory(),
            'refund_reason'   => $this->faker->randomElement(['Duplicate payment', 'Overpayment', 'Fee cancelled']),
        ]);
    }
}

