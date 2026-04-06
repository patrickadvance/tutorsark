<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\School\FeesManagement\Models\FeeStructure;
use App\Modules\School\FeesManagement\Models\StudentFee;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<StudentFee>
 */
class StudentFeeFactory extends Factory
{
    protected $model = StudentFee::class;

    public function definition(): array
    {
        $amount = $this->faker->randomFloat(2, 500, 50000);

        return [
            'user_id'             => User::factory(),
            'academic_student_id' => null,
            'fee_structure_id'    => FeeStructure::factory(),
            'amount'              => $amount,
            'discount_amount'     => 0,
            'discount_reason'     => null,
            'discount_by'         => null,
            'discount_at'         => null,
            'is_waived'           => false,
            'notes'               => $this->faker->optional(0.2)->sentence(),
            'generated_by'        => null,
        ];
    }

    /** State: fee has a discount applied. */
    public function withDiscount(?float $discountAmount = null): static
    {
        return $this->state(function (array $attributes) use ($discountAmount) {
            $discount = $discountAmount ?? $this->faker->randomFloat(2, 100, $attributes['amount'] * 0.5);

            return [
                'discount_amount' => $discount,
                'discount_reason' => $this->faker->randomElement(['Scholarship', 'Staff child', 'Hardship waiver', 'Partial bursary']),
                'discount_by'     => User::factory(),
                'discount_at'     => Carbon::now()->subDays($this->faker->numberBetween(1, 30)),
            ];
        });
    }

    /** State: fee is paid. */
    /** State: fee is waived. */
    public function waived(): static
    {
        return $this->state(fn () => [
            'is_waived'    => true,
            'waive_reason' => $this->faker->optional(0.6)->randomElement(['Scholarship', 'Staff child', 'Hardship waiver', 'Full bursary']),
            'waived_by'    => User::factory(),
            'waived_at'    => Carbon::now()->subDays($this->faker->numberBetween(1, 30)),
        ]);
    }
}
